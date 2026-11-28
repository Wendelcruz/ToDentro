<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * InfinitePay Checkout (https://www.infinitepay.io/checkout-documentacao)
 * - cria um link de pagamento (Pix ou cartão de crédito) por pedido;
 * - o webhook NÃO é assinado: todo aviso é confirmado de volta em /payment_check;
 * - não há estorno nem split pela API (estorno manual no app; repasse via Pix).
 */
final class InfinitePayGateway implements ManualRefunds, PaymentGateway
{
    /** @param array{base_url: string, handle: ?string, api_key: ?string, webhook_token: ?string} $cfg */
    public function __construct(private array $cfg) {}

    public function name(): string
    {
        return 'infinitepay';
    }

    public static function orderNsu(Order $order): string
    {
        return 'TD-'.$order->id;
    }

    public static function orderIdFromNsu(?string $nsu): ?int
    {
        return preg_match('/^TD-(\d+)$/', (string) $nsu, $m) ? (int) $m[1] : null;
    }

    private function handle(): string
    {
        $h = ltrim(trim((string) ($this->cfg['handle'] ?? '')), '$');
        if ($h === '') {
            throw new RuntimeException('InfiniteTag (INFINITEPAY_HANDLE) não configurada.');
        }

        return $h;
    }

    private function http()
    {
        $req = Http::baseUrl(rtrim($this->cfg['base_url'], '/'))->acceptJson()->asJson()->timeout(20)->retry(2, 500, throw: false);

        return ! empty($this->cfg['api_key']) ? $req->withHeaders(['X-Api-Key' => $this->cfg['api_key']]) : $req;
    }

    public function createCharge(Order $order): array
    {
        $order->loadMissing(['event', 'user', 'ticketType']);
        $ev = $order->event;
        $u = $order->user;
        // discrição: no Privê a fatura não cita o evento
        $description = $ev->adult
            ? 'Ingresso Tô Dentro Privê · pedido #'.$order->id
            : mb_substr('Ingresso '.$order->ticketType->label().' · '.$ev->title, 0, 120);

        $body = [
            'handle' => $this->handle(),
            'order_nsu' => self::orderNsu($order),
            'items' => [['quantity' => 1, 'price' => $order->total_cents, 'description' => $description]],
            'redirect_url' => route('orders.show', $order),
            'webhook_url' => route('webhook.infinitepay', ['token' => (string) $this->cfg['webhook_token']]),
            'customer' => array_filter([
                'name' => $u->name,
                'email' => $u->email,
                'phone_number' => $u->phone ? '+55'.$u->phone : null,
            ]),
        ];
        if (! empty($this->cfg['api_key'])) {
            // com API Key: o link vale só durante a reserva do ingresso e para um único pagamento
            $body['options'] = [
                'single_payment' => true,
                'valid_until' => now()->addMinutes((int) config('todentro.reserve_minutes'))->toIso8601String(),
            ];
        }

        $res = $this->http()->post('/links', $body);
        if (! $res->successful()) {
            throw new RuntimeException('InfinitePay recusou o link: HTTP '.$res->status().' '.mb_substr($res->body(), 0, 300));
        }
        $url = $res->json('url') ?? $res->json('link') ?? $res->json('checkout_url') ?? $res->json('data.url');
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('InfinitePay não devolveu a URL do link de pagamento.');
        }

        return ['ref' => self::orderNsu($order), 'pay_url' => $url, 'split' => false];
    }

    /**
     * Confirma na InfinitePay se o pagamento foi aprovado.
     *
     * @return array{paid: bool, amount: ?int, paid_amount: ?int, capture_method: ?string}
     */
    public function check(Order $order, string $transactionNsu, string $slug): array
    {
        $res = $this->http()->post('/payment_check', [
            'handle' => $this->handle(),
            'order_nsu' => self::orderNsu($order),
            'transaction_nsu' => $transactionNsu,
            'slug' => $slug,
        ]);
        if (! $res->successful()) {
            throw new RuntimeException('Falha ao consultar a InfinitePay: HTTP '.$res->status());
        }

        return [
            'paid' => $res->json('success') === true && $res->json('paid') === true,
            'amount' => $res->json('amount'),
            'paid_amount' => $res->json('paid_amount'),
            'capture_method' => $res->json('capture_method'),
        ];
    }

    public function refund(Order $order): void
    {
        // sem estorno pela API: o pedido entra na fila de estornos manuais (OrderService::refund)
    }
}
