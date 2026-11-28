<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payout;
use App\Models\SupportThread;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $paid = Order::where('status', 'paid');

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'members' => User::active()->where('role', 'participant')->count(),
                'producers' => User::active()->where('role', 'producer')->count(),
                'requests' => User::active()->where('role', 'participant')->where('producer_request', true)->count(),
                'events' => Event::published()->where('ends_at', '>', now())->count(),
                'gross' => (int) (clone $paid)->sum('total_cents'),
                'fees' => (int) (clone $paid)->sum('fee_cents'),
                'payouts' => Payout::where('status', 'requested')->count(),
                'refunds' => Order::whereNotNull('manual_refund_at')->whereNull('manual_refund_done_at')->count(),
                'support' => SupportThread::where('status', 'open')->count(),
            ],
            'events' => Event::with(['producer:id,name', 'city:id,name'])->latest('starts_at')->limit(50)->get()
                ->map(fn (Event $e) => [
                    'id' => $e->id,
                    'title' => $e->title,
                    'producer' => $e->producer->name,
                    'city' => $e->city->name,
                    'starts_at' => $e->starts_at->toIso8601String(),
                    'status' => $e->status,
                    'adult' => $e->adult,
                ]),
        ]);
    }
}
