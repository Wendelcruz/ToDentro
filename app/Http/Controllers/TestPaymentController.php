<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Página de pagamento de mentira, só existe no modo simulado. */
class TestPaymentController extends Controller
{
    public function __construct(private PaymentGateway $gateway, private OrderService $orders) {}

    public function show(Request $request, Order $order): Response|RedirectResponse
    {
        abort_unless($this->gateway->name() === 'simulado', 404);
        if ($redirect = OrderController::authorizeOrder($request, $order)) {
            return $redirect;
        }
        if ($order->status !== 'pending') {
            return to_route('orders.show', $order);
        }
        $order->load('event');

        return Inertia::render('orders/TestPayment', [
            'order' => ['id' => $order->id, 'total' => $order->total_cents],
            'event' => ['title' => $order->event->title],
        ]);
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        abort_unless($this->gateway->name() === 'simulado', 404);
        if ($redirect = OrderController::authorizeOrder($request, $order)) {
            return $redirect;
        }
        if ($order->status === 'pending') {
            $this->orders->markPaid($order);
        }

        return to_route('orders.show', $order)->with('success', 'Pagamento de teste aprovado. Você está dentro!');
    }
}
