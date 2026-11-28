<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\SupportThread;
use App\Services\AdultArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        // participantes só veem assuntos +18 com a área desbloqueada
        $hideAdult = $u->role === 'participant' && ! AdultArea::peek($u);

        $threads = SupportThread::with(['user:id,name', 'event:id,title,adult,producer_id'])
            ->when(! $u->isAdmin(), fn (Builder $q) => $q->where(function (Builder $q) use ($u) {
                $q->where('user_id', $u->id);
                if ($u->role === 'producer') {
                    $q->orWhereHas('event', fn ($e) => $e->where('producer_id', $u->id));
                }
            }))
            ->when($hideAdult, fn (Builder $q) => $q->whereDoesntHave('event', fn ($e) => $e->where('adult', true)))
            ->orderByRaw("status = 'closed'")
            ->latest('updated_at')
            ->limit(200)
            ->get();

        $myEvents = Event::query()
            ->whereHas('orders', fn ($q) => $q->where('user_id', $u->id)->whereIn('status', ['paid', 'refunded']))
            ->when($hideAdult, fn ($q) => $q->where('adult', false))
            ->orderByDesc('starts_at')
            ->get(['id', 'title']);

        return Inertia::render('support/Index', [
            'threads' => $threads->map(fn (SupportThread $t) => [
                'id' => $t->id,
                'subject' => $t->subject,
                'status' => $t->status,
                'user' => $t->user->name,
                'mine' => $t->user_id === $u->id,
                'event' => $t->event?->title,
                'updated_at' => $t->updated_at->toIso8601String(),
            ]),
            'myEvents' => $myEvents,
            'preEvent' => $request->integer('evento') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $u = $request->user();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
            'event_id' => ['nullable', 'integer'],
        ], [], ['subject' => 'assunto', 'body' => 'mensagem']);

        // só pode vincular a um evento em que comprou
        $eventId = ! empty($data['event_id']) && $u->orders()->where('event_id', $data['event_id'])->exists()
            ? (int) $data['event_id'] : null;

        $thread = SupportThread::create([
            'user_id' => $u->id,
            'event_id' => $eventId,
            'subject' => $data['subject'],
            'status' => 'open',
        ]);
        $thread->messages()->create(['user_id' => $u->id, 'body' => $data['body']]);

        return to_route('support.show', $thread)->with('success', 'Chamado aberto. Vamos responder por aqui.');
    }

    public function show(Request $request, SupportThread $thread): Response|RedirectResponse
    {
        if ($redirect = $this->authorizeThread($request, $thread)) {
            return $redirect;
        }
        $thread->load(['event:id,title', 'messages.user:id,name,role']);
        $u = $request->user();

        return Inertia::render('support/Show', [
            'thread' => [
                'id' => $thread->id,
                'subject' => $thread->subject,
                'status' => $thread->status,
                'event' => $thread->event?->title,
                'messages' => $thread->messages->map(fn ($m) => [
                    'id' => $m->id,
                    'body' => $m->body,
                    'author' => $m->user->name,
                    'staff' => $m->user_id !== $thread->user_id,
                    'mine' => $m->user_id === $u->id,
                    'created_at' => $m->created_at->toIso8601String(),
                ]),
            ],
        ]);
    }

    public function reply(Request $request, SupportThread $thread): RedirectResponse
    {
        if ($redirect = $this->authorizeThread($request, $thread)) {
            return $redirect;
        }
        $u = $request->user();
        if ($request->boolean('close')) {
            $thread->update(['status' => 'closed']);

            return back()->with('success', 'Chamado encerrado.');
        }
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'mensagem']);
        $thread->messages()->create(['user_id' => $u->id, 'body' => $data['body']]);
        $thread->update(['status' => $thread->user_id === $u->id ? 'open' : 'answered']);
        $thread->touch();

        return back();
    }

    private function authorizeThread(Request $request, SupportThread $thread): ?RedirectResponse
    {
        $u = $request->user();
        $thread->loadMissing('event:id,adult,producer_id');
        abort_unless($thread->canBeAccessedBy($u), 404);
        if ($u->role === 'participant' && $thread->event?->adult && ! AdultArea::unlocked($u)) {
            $request->session()->put('adult_intended', $request->getRequestUri());

            return to_route('adult.gate');
        }

        return null;
    }
}
