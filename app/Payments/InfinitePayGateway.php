<?php

namespace App\Payments;

use App\Models\FeeInvoice;
use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * InfinitePay Checkout (https://www.infinitepay.io/checkout-documentacao)
 * - cria um link de pagamento (Pix ou cartão de crédito) por pedido;
 * - o dinheiro vai para a conta do Tô Dentro ou, se o produtor foi aprovado para
 *   receber direto, para a InfiniteTag dele (receiver = producer);
 * - o webhook NÃO é assinado: todo aviso é confirmado de volta em /payment_check;
 * - não há estorno nem split pela API.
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

    public static function cleanHandle(?string $h): string
    {
        return ltrim(trim((string) $h), '$');
    }

    public function platformHandle(): string
    {
        $h = self::cleanHandle($this->cfg['handle'] ?? '');
        if ($h === '') {
            throw new RuntimeException('InfiniteTag do Tô Dentro (INFINITEPAY_HANDLE) não configurada.');
        }

        return $h;
    }

    /** Conta que recebe o pedido: a do produtor (se aprovado) ou a do Tô Dentro. */
    public function handleFor(Order $order): string
    {
        if ($order->receiver === 'producer') {
            $h = self::cleanHandle($order->event->producer->infinitepay_handle);
            if ($h === '') {
                throw new RuntimeException('Produtor sem InfiniteTag cadastrada.');
            }

            return $h;
        }

        return $this->platformHandle();
    }

    /** A API Key é da conta do Tô Dentro: só vai junto quando a conta que recebe é a nossa. */
    private function http(bool $platform): PendingRequest
    {
        $req = Http::baseUrl(rtrim($this->cfg['base_url'], '/'))->acceptJson()->asJson()->timeout(20)->retry(2, 500, throw: false);

        return $platform && ! empty($this->cfg['api_key']) ? $req->withHeaders(['X-Api-Key' => $this->cfg['api_key']]) : $req;
    }

    /**
     * A API da InfinitePay responde 400 a qualquer caractere fora do ASCII (testado em 28/11/2026),
     * então descrição e nome vão sem acento ("Tô Dentro" -> "To Dentro", "Conceição" -> "Conceicao").
     */
    public static function ascii(?string $text): ?string
    {
        return $text === null ? null : trim(preg_replace('/[^\x20-\x7E]/', '', Str::ascii($text)));
    }

    /** @param array<string, mixed> $customer */
    private function link(string $handle, bool $platform, string $nsu, int $cents, string $description, string $redirect, array $customer): string
    {
        $customer['name'] = self::ascii($customer['name'] ?? null);
        $body = [
            'handle' => $handle,
            'order_nsu' => $nsu,
            'items' => [['quantity' => 1, 'price' => $cents, 'description' => self::ascii($description)]],
            'redirect_url' => $redirect,
            'webhook_url' => route('webhook.infinitepay', ['token' => (string) $this->cfg['webhook_token']]),
            'customer' => array_filter($customer),
        ];
        if ($platform && ! empty($this->cfg['api_key'])) {
            // com API Key: o link vale só durante a reserva e para um único pagamento
            $body['options'] = [
                'single_payment' => true,
                'valid_until' => now()->addMinutes((int) config('todentro.reserve_minutes'))->toIso8601String(),
            ];
        }

        $res = $this->http($platform)->post('/links', $body);
        if (! $res->successful()) {
            throw new RuntimeException('InfinitePay recusou o link: HTTP '.$res->status().' '.mb_substr($res->body(), 0, 300));
        }
        $url = $res->json('url') ?? $res->json('link') ?? $res->json('checkout_url') ?? $res->json('data.url');
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('InfinitePay não devolveu a URL do link de pagamento.');
        }

        return $url;
    }

    public function createCharge(Order $order): array
    {
        $order->loadMissing(['event.producer', 'user', 'ticketType']);
        $ev = $order->event;
        $u = $order->user;
        // discrição: no Privê a fatura não cita o evento
        $description = $ev->adult
            ? 'Ingresso Tô Dentro Privê · pedido #'.$order->id
            : mb_substr('Ingresso '.$order->ticketType->label().' · '.$ev->title, 0, 120);
        $platform = $order->receiver !== 'producer';

        $url = $this->link($this->handleFor($order), $platform, self::orderNsu($order), $order->total_cents, $description, route('orders.show', $order), [
            'name' => $u->name,
            'email' => $u->email,
            'phone_number' => $u->phone ? '+55'.$u->phone : null,
        ]);

        // pedido pago direto ao produtor conta como "split": não entra no caixa do Tô Dentro
        return ['ref' => self::orderNsu($order), 'pay_url' => $url, 'split' => ! $platform];
    }

    /** Link para o produtor pagar a fatura da taxa (vai para a conta do Tô Dentro). */
    public function invoiceLink(FeeInvoice $invoice): string
    {
        $p = $invoice->producer;

        return $this->link($this->platformHandle(), true, FeeInvoice::nsu($invoice), $invoice->amount_cents,
            'Taxa Tô Dentro · fatura #'.$invoice->id, route('producer.fees'),
            ['name' => $p->name, 'email' => $p->email, 'phone_number' => $p->phone ? '+55'.$p->phone : null]);
    }

    /**
     * Confirma na InfinitePay se o pagamento foi aprovado.
     *
     * @return array{paid: bool, amount: ?int, paid_amount: ?int, capture_method: ?string}
     */
    public function checkPayment(string $handle, bool $platform, string $nsu, string $transactionNsu, string $slug): array
    {
        $res = $this->http($platform)->post('/payment_check', [
            'handle' => $handle,
            'order_nsu' => $nsu,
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

    /** @return array{paid: bool, amount: ?int, paid_amount: ?int, capture_method: ?string} */
    public function check(Order $order, string $transactionNsu, string $slug): array
    {
        $order->loadMissing('event.producer');

        return $this->checkPayment($this->handleFor($order), $order->receiver !== 'producer', self::orderNsu($order), $transactionNsu, $slug);
    }

    public function refund(Order $order): void
    {
        // sem estorno pela API: o pedido entra na fila de estornos manuais (OrderService::refund)
    }
}
