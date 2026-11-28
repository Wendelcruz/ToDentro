<?php

namespace App\Http\Controllers\Producer;

use App\Models\Event;
use App\Services\EventCash;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends ProducerController
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        $events = Event::with('city:id,name')
            ->where('producer_id', $u->id)
            ->withCount([
                'tickets as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', 'paid')),
                'tickets as inside' => fn ($q) => $q->whereNotNull('checked_in_at'),
            ])
            ->orderByDesc('starts_at')
            ->get();

        $totals = ['gross' => 0, 'producer' => 0, 'available' => 0];
        $rows = $events->map(function (Event $e) use (&$totals) {
            $cash = EventCash::for($e);
            $totals['gross'] += $cash['gross'];
            $totals['producer'] += $cash['producer'];
            if ($cash['released']) {
                $totals['available'] += $cash['available'];
            }

            return [
                'id' => $e->id,
                'title' => $e->title,
                'starts_at' => $e->starts_at->toIso8601String(),
                'past' => $e->ends_at->isPast(),
                'status' => $e->status,
                'adult' => $e->adult,
                'city' => $e->city->name,
                'sold' => $e->sold,
                'inside' => $e->inside,
                'producer_cents' => $cash['producer'],
            ];
        });

        return Inertia::render('producer/Dashboard', [
            'events' => $rows,
            'totals' => $totals,
            'pixKey' => (bool) $u->pix_key,
        ]);
    }
}
