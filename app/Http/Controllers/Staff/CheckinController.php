<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Br;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portaria: a equipe só vê eventos do seu produtor; o produtor, os próprios;
 * o admin, todos. Só aparece nome, tipo e parte do CPF do participante.
 */
class CheckinController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        $events = Event::query()
            ->when(! $u->isAdmin(), fn ($q) => $q->where('producer_id', $u->producerScopeId()))
            ->where('status', 'published')
            ->where('ends_at', '>', now()->subDay())
            ->orderBy('starts_at')
            ->get(['id', 'title', 'starts_at', 'ends_at', 'adult']);

        return Inertia::render('staff/Index', [
            'events' => $events->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'starts_at' => $e->starts_at->toIso8601String(),
                'live' => $e->starts_at->copy()->subHours(3)->isPast() && $e->ends_at->isFuture(),
                'adult' => $e->adult,
            ]),
        ]);
    }

    public function show(Request $request, Event $event): Response
    {
        $this->authorizeEvent($request->user(), $event);

        return Inertia::render('staff/Scanner', [
            'event' => ['id' => $event->id, 'title' => $event->title, 'starts_at' => $event->starts_at->toIso8601String()],
            'stats' => $this->stats($event),
        ]);
    }

    public function scan(Request $request, Event $event): JsonResponse
    {
        $u = $request->user();
        $this->authorizeEvent($u, $event);

        $code = strtoupper(trim((string) $request->input('code')));
        // aceita também o link do ingresso lido por engano
        if (preg_match('#/ingresso/([A-Z0-9]+)#i', $code, $m)) {
            $code = strtoupper($m[1]);
        }
        $t = $code !== '' ? Ticket::with('order:id,status,crs')->where('code', $code)->first() : null;

        $reply = fn (string $result, string $message, ?Ticket $t = null) => response()->json([
            'result' => $result,
            'message' => $message,
            'ticket' => $t ? $this->ticketData($t) : null,
            'stats' => $this->stats($event),
        ]);

        if (! $t) {
            return $reply('error', 'Ingresso não encontrado.');
        }
        if ($t->event_id !== $event->id) {
            return $reply('error', 'Este ingresso é de outro evento.', $t);
        }
        if ($t->order->status !== 'paid' || $t->status !== 'valid') {
            return $reply('error', 'Ingresso cancelado ou não pago.', $t);
        }
        if ($t->checked_in_at) {
            return $reply('warning', 'Este ingresso JÁ ENTROU às '.$t->checked_in_at->format('H:i').'.', $t);
        }

        // atualização condicional: se dois aparelhos lerem ao mesmo tempo, só um libera
        $n = Ticket::whereKey($t->id)->whereNull('checked_in_at')
            ->update(['checked_in_at' => now(), 'checked_in_by' => $u->id]);
        if ($n !== 1) {
            return $reply('warning', 'Este ingresso acabou de ser lido em outro aparelho.', $t->refresh());
        }

        return $reply('ok', 'Entrada liberada', $t);
    }

    public function search(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEvent($request->user(), $event);
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 3) {
            return response()->json(['results' => []]);
        }
        $digits = Br::digits($term);

        $rows = Ticket::with('order:id,status,crs')
            ->where('event_id', $event->id)
            ->where('status', 'valid')
            ->whereHas('order', fn ($q) => $q->where('status', 'paid'))
            ->where(function ($q) use ($term, $digits) {
                $q->where('holder_name', 'like', '%'.addcslashes($term, '%_\\').'%');
                if (strlen($digits) >= 3) {
                    $q->orWhere('holder_cpf', 'like', $digits.'%');
                }
            })
            ->orderBy('holder_name')
            ->limit(20)
            ->get();

        return response()->json(['results' => $rows->map(fn (Ticket $t) => $this->ticketData($t))]);
    }

    private function authorizeEvent(User $u, Event $event): void
    {
        abort_unless($u->isAdmin() || $u->producerScopeId() === $event->producer_id, 404);
    }

    /** @return array<string, mixed> */
    private function ticketData(Ticket $t): array
    {
        return [
            'code' => $t->code,
            'name' => $t->holder_name,
            'cpf' => Br::maskCpf($t->holder_cpf),
            'label' => $t->label,
            'color' => $t->color,
            'inside' => (bool) $t->checked_in_at,
            'checked_in_at' => $t->checked_in_at?->format('H:i'),
            'crs' => $t->order?->crs,
        ];
    }

    /** @return array{total:int, inside:int} */
    private function stats(Event $event): array
    {
        $base = Ticket::where('event_id', $event->id)->where('status', 'valid')
            ->whereHas('order', fn ($q) => $q->where('status', 'paid'));

        return ['total' => (clone $base)->count(), 'inside' => (clone $base)->whereNotNull('checked_in_at')->count()];
    }
}
