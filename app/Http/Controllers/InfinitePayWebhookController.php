<?php

namespace App\Http\Controllers;

use App\Models\FeeInvoice;
use App\Models\Order;
use App\Models\WebhookLog;
use App\Payments\InfinitePayGateway;
use App\Payments\PaymentGateway;
use App\Services\FeeBilling;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * POST /webhook/infinitepay/{token}
 * O webhook da InfinitePay não é assinado: o token na URL filtra chamadas aleatórias
 * e o pagamento só é aceito depois de confirmado em /payment_check.
 */
class InfinitePayWebhookController extends Controller
{
    public function __invoke(Request $request, string $token, PaymentGateway $gateway, OrderService $orders, FeeBilling $billing): JsonResponse
    {
        $expected = (string) config('todentro.payments.infinitepay.webhook_token');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        WebhookLog::create(['gateway' => 'infinitepay', 'event' => 'payment', 'payload' => $request->getContent()]);

        $txn = (string) $request->input('transaction_nsu', '');
        $slug = (string) ($request->input('invoice_slug') ?? $request->input('slug', ''));

        // fatura da taxa paga pelo produtor
        if ($invoice = FeeInvoice::find(FeeInvoice::idFromNsu($request->input('order_nsu')))) {
            try {
                if ($txn !== '' && $slug !== '') {
                    $billing->confirm($invoice, $txn, $slug);
                }
            } catch (Throwable $e) {
                Log::warning('InfinitePay: falha ao confirmar fatura', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);

                return response()->json(['error' => 'retry'], 400);
            }

            return response()->json(['received' => true]);
        }

        $order = Order::find(InfinitePayGateway::orderIdFromNsu($request->input('order_nsu')));
        if (! $order || $txn === '' || $slug === '' || ! $gateway instanceof InfinitePayGateway) {
            // não é nosso ou veio incompleto: confirma o recebimento para não haver reenvio infinito
            return response()->json(['received' => true]);
        }

        try {
            self::confirm($order, $txn, $slug, $gateway, $orders, $request->input('receipt_url'));
        } catch (Throwable $e) {
            Log::warning('InfinitePay: falha ao confirmar pagamento', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['error' => 'retry'], 400); // a InfinitePay tenta de novo
        }

        return response()->json(['received' => true]);
    }

    /** Confirma na InfinitePay e libera os ingressos (idempotente). */
    public static function confirm(Order $order, string $txn, string $slug, InfinitePayGateway $gateway, OrderService $orders, ?string $receiptUrl = null): bool
    {
        if ($order->status === 'paid') {
            return true;
        }
        $check = $gateway->check($order, $txn, $slug);
        if (! $check['paid'] || (int) $check['amount'] !== $order->total_cents) {
            return false;
        }
        $order->forceFill([
            'gateway_txn' => mb_substr($txn, 0, 80),
            'gateway_slug' => mb_substr($slug, 0, 80),
            'capture_method' => $check['capture_method'] ? mb_substr((string) $check['capture_method'], 0, 20) : null,
            'receipt_url' => is_string($receiptUrl) && str_starts_with($receiptUrl, 'https://') ? mb_substr($receiptUrl, 0, 255) : null,
        ])->save();
        $orders->markPaid($order);

        return true;
    }
}
