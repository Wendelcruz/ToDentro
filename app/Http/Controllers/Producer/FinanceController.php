<?php

namespace App\Http\Controllers\Producer;

use App\Models\Event;
use App\Models\Payout;
use App\Services\EventCash;
use App\Support\Br;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends ProducerController
{
    public function index(Request $request): Response
    {
        $u = $request->user();

        return Inertia::render('producer/Finance', [
            'pixKey' => $u->pix_key,
            'split' => (bool) $u->asaas_wallet_id,
            'refundDays' => (int) config('todentro.refund_days'),
            'payouts' => Payout::with('event:id,title')->where('producer_id', $u->id)->latest('id')->get()
                ->map(fn (Payout $p) => [
                    'id' => $p->id,
                    'event' => $p->event->title,
                    'event_id' => $p->event_id,
                    'amount' => $p->amount_cents,
                    'status' => $p->status,
                    'note' => $p->note,
                    'created_at' => $p->created_at->toIso8601String(),
                    'paid_at' => $p->paid_at?->toIso8601String(),
                ]),
        ]);
    }

    public function updatePix(Request $request): RedirectResponse
    {
        $data = $request->validate(['pix_key' => ['nullable', 'string', 'max:160']], [], ['pix_key' => 'chave Pix']);
        $request->user()->update(['pix_key' => trim((string) ($data['pix_key'] ?? '')) ?: null]);

        return back()->with('success', 'Chave Pix salva.');
    }

    public function requestPayout(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $producer = $event->producer;
        if (! $producer->pix_key) {
            return to_route('producer.finance')->with('error', 'Cadastre sua chave Pix antes de pedir o repasse.');
        }

        // evita dois pedidos simultâneos para o mesmo evento
        return Cache::lock('payout:'.$event->id, 10)->block(5, function () use ($event, $producer) {
            $cash = EventCash::for($event);
            $back = to_route('producer.events.show', [$event, 'aba' => 'caixa']);
            if ($cash['available'] <= 0) {
                $msg = $cash['pending'] > 0 && $cash['next_release']
                    ? 'Ainda não há saldo livre: os pedidos estão no prazo de desistência. O próximo valor é liberado em '.Carbon::parse($cash['next_release'])->format('d/m/Y H:i').'.'
                    : 'Não há saldo disponível para repasse.';

                return $back->with('error', $msg);
            }
            Payout::create([
                'event_id' => $event->id,
                'producer_id' => $producer->id,
                'amount_cents' => $cash['available'],
                'pix_key' => $producer->pix_key,
                'status' => 'requested',
            ]);

            return $back->with('success', 'Repasse de '.Br::money($cash['available']).' solicitado. Ele será feito via Pix para a sua chave.');
        });
    }
}
