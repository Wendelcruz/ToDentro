<?php

namespace App\Http\Controllers\Producer;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Links de convite para a área +18. */
class InviteController extends ProducerController
{
    public function index(Request $request): Response
    {
        $u = $request->user();

        return Inertia::render('producer/Invites', [
            'invites' => Invite::where('created_by', $u->id)->latest('id')->limit(100)->get()
                ->map(fn (Invite $i) => [
                    'id' => $i->id,
                    'code' => $i->code,
                    'url' => route('adult.invite', $i->code),
                    'uses' => $i->uses,
                    'max_uses' => $i->max_uses,
                    'expires_at' => $i->expires_at?->toIso8601String(),
                    'expired' => $i->expires_at?->isPast() ?? false,
                    'note' => $i->note,
                ]),
            'members' => User::where('invited_by', $u->id)->where('adult_access', true)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max_uses' => ['required', 'integer', 'min:1', 'max:1000'],
            'days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'note' => ['nullable', 'string', 'max:160'],
        ], [], ['max_uses' => 'limite de usos', 'days' => 'validade', 'note' => 'anotação']);

        $days = (int) ($data['days'] ?? 0);
        $invite = Invite::generate($request->user()->id, (int) $data['max_uses'], $days > 0 ? now()->addDays($days) : null, $data['note'] ?? null);

        return back()->with('success', 'Convite criado: '.$invite->code);
    }
}
