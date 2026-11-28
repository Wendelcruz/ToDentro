<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\RefundCompleted;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Estornos que o gateway não faz pela API (InfinitePay): o admin faz no app e marca aqui. */
class RefundController extends Controller
{
    public function index(): Response
    {
        $orders = Order::with(['user:id,name,email,phone', 'event:id,title'])
            ->whereNotNull('manual_refund_at')
            ->orderByRaw('manual_refund_done_at is not null')
            ->latest('manual_refund_at')
            ->limit(300)
            ->get();

        return Inertia::render('admin/Refunds', [
            'refunds' => $orders->map(fn (Order $o) => [
                'id' => $o->id,
                'event' => $o->event->title,
                'buyer' => $o->user->name,
                'email' => $o->user->email,
                'amount' => $o->total_cents,
                'gateway' => $o->gateway,
                'transaction' => $o->gateway_txn,
                'slug' => $o->gateway_slug,
                'method' => $o->capture_method,
                'receipt_url' => $o->receipt_url,
                'paid_at' => $o->paid_at?->toIso8601String(),
                'requested_at' => $o->manual_refund_at->toIso8601String(),
                'done_at' => $o->manual_refund_done_at?->toIso8601String(),
                'receiver' => $o->receiver,
            ]),
        ]);
    }

    public function done(Order $order): RedirectResponse
    {
        abort_unless($order->manual_refund_at && ! $order->manual_refund_done_at, 422);
        $order->forceFill(['manual_refund_done_at' => now()])->save();
        if ($order->user()->where('status', 'active')->exists()) {
            $order->user->notify(new RefundCompleted($order)); // avisa o comprador
        }

        return back()->with('success', "Estorno do pedido #{$order->id} marcado como feito.");
    }
}
