<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PayoutController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Payouts', [
            'payouts' => Payout::with(['event:id,title,ends_at', 'producer:id,name,email'])
                ->orderByRaw("status = 'requested' desc")->latest('id')->limit(200)->get()
                ->map(fn (Payout $p) => [
                    'id' => $p->id,
                    'event' => $p->event->title,
                    'event_id' => $p->event_id,
                    'producer' => $p->producer->name,
                    'email' => $p->producer->email,
                    'amount' => $p->amount_cents,
                    'pix_key' => $p->pix_key,
                    'status' => $p->status,
                    'note' => $p->note,
                    'created_at' => $p->created_at->toIso8601String(),
                    'paid_at' => $p->paid_at?->toIso8601String(),
                ]),
        ]);
    }

    public function update(Request $request, Payout $payout): RedirectResponse
    {
        abort_unless($payout->status === 'requested', 422, 'Este repasse já foi resolvido.');
        $data = $request->validate([
            'action' => ['required', Rule::in(['paid', 'reject'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['action'] === 'paid') {
            $payout->update(['status' => 'paid', 'paid_at' => now(), 'note' => $data['note'] ?? null]);

            return back()->with('success', 'Repasse marcado como pago.');
        }
        $payout->update(['status' => 'rejected', 'note' => $data['note'] ?? null]);

        return back()->with('success', 'Repasse recusado. O saldo volta a ficar disponível para o produtor.');
    }
}
