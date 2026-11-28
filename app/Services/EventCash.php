<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Payout;
use Illuminate\Support\Carbon;

/**
 * Caixa por evento: vendas, taxa, parte do produtor, reembolsos e repasses.
 * O produtor saca a qualquer momento o valor de pedidos que o cliente não pode mais
 * cancelar (passado o prazo de desistência ou a partir do dia do evento).
 */
class EventCash
{
    public static function for(Event $event): array
    {
        $r = $event->orders()->toBase()->selectRaw("
            COALESCE(SUM(CASE WHEN status = 'paid' THEN total_cents END), 0) AS gross,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN fee_cents END), 0) AS fees,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN producer_cents END), 0) AS producer,
            COALESCE(SUM(CASE WHEN status = 'paid' AND split = 1 THEN producer_cents END), 0) AS split_paid,
            COALESCE(SUM(CASE WHEN status = 'refunded' THEN total_cents END), 0) AS refunded,
            COUNT(CASE WHEN status = 'paid' THEN 1 END) AS orders_paid
        ")->first();

        // parte do produtor ainda sujeita a desistência (só pedidos sem split: o split já foi para ele)
        $now = Carbon::now();
        $eventDay = $event->starts_at->copy()->startOfDay();
        $cutoff = $now->copy()->subDays((int) config('todentro.refund_days'));
        $inRefundWindow = $now->lt($eventDay)
            ? $event->orders()->where('status', 'paid')->where('split', false)->where('paid_at', '>', $cutoff)
            : null;
        $pending = $inRefundWindow ? (int) (clone $inRefundWindow)->sum('producer_cents') : 0;
        // quando o próximo valor fica livre: o pedido mais antigo ainda no prazo, ou a 0h do dia do evento
        $oldest = $inRefundWindow ? (clone $inRefundWindow)->min('paid_at') : null;
        $nextRelease = $oldest ? Carbon::parse($oldest)->addDays((int) config('todentro.refund_days')) : null;
        if ($nextRelease && $nextRelease->gt($eventDay)) {
            $nextRelease = $eventDay;
        }

        $payouts = (int) Payout::where('event_id', $event->id)->whereIn('status', ['requested', 'paid'])->sum('amount_cents');
        $paidOut = (int) Payout::where('event_id', $event->id)->where('status', 'paid')->sum('amount_cents');
        $held = (int) $r->producer - (int) $r->split_paid;

        return [
            'gross' => (int) $r->gross,
            'fees' => (int) $r->fees,
            'producer' => (int) $r->producer,
            'split_paid' => (int) $r->split_paid,
            'refunded' => (int) $r->refunded,
            'orders_paid' => (int) $r->orders_paid,
            'held' => $held,
            'pending' => $pending,
            'next_release' => $nextRelease?->toIso8601String(),
            'payouts' => $payouts,
            'paid_out' => $paidOut,
            'available' => max(0, $held - $pending - $payouts),
        ];
    }
}
