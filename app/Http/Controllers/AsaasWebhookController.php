<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\WebhookLog;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /webhook/asaas (sem CSRF; autenticado pelo token do header) */
class AsaasWebhookController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): JsonResponse
    {
        $expected = (string) config('todentro.payments.asaas.webhook_token');
        $token = (string) $request->header('asaas-access-token', '');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $event = (string) $request->input('event', '');
        WebhookLog::create([
            'gateway' => 'asaas',
            'event' => mb_substr($event, 0, 60),
            'payload' => $request->getContent(),
        ]);

        $ref = (string) $request->input('payment.id', '');
        $order = $ref !== '' ? Order::where('gateway_ref', $ref)->first() : null;
        if ($order) {
            match ($event) {
                'PAYMENT_CONFIRMED', 'PAYMENT_RECEIVED' => $orders->markPaid($order),
                'PAYMENT_REFUNDED', 'PAYMENT_CHARGEBACK_REQUESTED' => $orders->markRefunded($order),
                'PAYMENT_OVERDUE', 'PAYMENT_DELETED' => $orders->cancelPending($order),
                default => null,
            };
        }

        return response()->json(['received' => true]);
    }
}
