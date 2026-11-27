<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Payout;

/** Caixa por evento: vendas, taxa, parte do produtor, reembolsos e repasses. */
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

        $payouts = (int) Payout::where('event_id', $event->id)->whereIn('status', ['requested', 'paid'])->sum('amount_cents');
        $paidOut = (int) Payout::where('event_id', $event->id)->where('status', 'paid')->sum('amount_cents');
        $held = (int) $r->producer - (int) $r->split_paid;
        $releaseAt = $event->ends_at->copy()->addDays((int) config('todentro.release_days'));

        return [
            'gross' => (int) $r->gross,
            'fees' => (int) $r->fees,
            'producer' => (int) $r->producer,
            'split_paid' => (int) $r->split_paid,
            'refunded' => (int) $r->refunded,
            'orders_paid' => (int) $r->orders_paid,
            'held' => $held,
            'payouts' => $payouts,
            'paid_out' => $paidOut,
            'available' => max(0, $held - $payouts),
            'release_at' => $releaseAt->toIso8601String(),
            'released' => now()->gte($releaseAt),
        ];
    }
}
