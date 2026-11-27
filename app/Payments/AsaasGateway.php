<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Asaas (https://docs.asaas.com). Cobrança com billingType UNDEFINED:
 * o comprador escolhe Pix, cartão de crédito ou débito na fatura do Asaas.
 * Quando o produtor tem walletId (subconta), o valor dele vai por split.
 */
final class AsaasGateway implements PaymentGateway
{
    public function __construct(private array $cfg)
    {
        if (empty($cfg['api_key'])) {
            throw new RuntimeException('Configure ASAAS_API_KEY no .env');
        }
    }

    public function name(): string
    {
        return 'asaas';
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->cfg['base_url'], '/'))
            ->withHeaders(['access_token' => $this->cfg['api_key'], 'User-Agent' => 'todentro'])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function request(string $method, string $path, array $body = []): array
    {
        $res = $this->http()->send($method, $path, ['json' => $body]);
        if ($res->failed()) {
            Log::warning("Asaas {$method} {$path} -> {$res->status()} {$res->body()}");
            $msg = $res->json('errors.0.description') ?? ('HTTP '.$res->status());
            throw new RuntimeException('Asaas: '.$msg);
        }

        return $res->json() ?? [];
    }

    private function customerId(User $buyer): string
    {
        if ($buyer->asaas_customer_id) {
            return $buyer->asaas_customer_id;
        }
        $c = $this->request('POST', '/customers', [
            'name' => $buyer->name,
            'cpfCnpj' => $buyer->cpf,
            'email' => $buyer->email,
            'mobilePhone' => $buyer->phone ?: null,
            'notificationDisabled' => true,
        ]);
        $buyer->forceFill(['asaas_customer_id' => $c['id']])->save();

        return $c['id'];
    }

    public function createCharge(Order $order): array
    {
        $producer = $order->event->producer;
        $body = [
            'customer' => $this->customerId($order->user),
            'billingType' => 'UNDEFINED',
            'value' => $order->total_cents / 100,
            'dueDate' => now()->addDay()->toDateString(),
            'description' => mb_substr(config('app.name').' - ingresso #'.$order->id, 0, 120),
            'externalReference' => 'order:'.$order->id,
            'callback' => [
                'successUrl' => route('orders.show', $order),
                'autoRedirect' => true,
            ],
        ];
        $split = false;
        if ($producer->asaas_wallet_id && $order->producer_cents > 0) {
            $body['split'] = [[
                'walletId' => $producer->asaas_wallet_id,
                'fixedValue' => $order->producer_cents / 100,
            ]];
            $split = true;
        }
        $p = $this->request('POST', '/payments', $body);

        return ['ref' => $p['id'], 'pay_url' => $p['invoiceUrl'], 'split' => $split];
    }

    public function refund(Order $order): void
    {
        $this->request('POST', '/payments/'.rawurlencode($order->gateway_ref).'/refund');
    }
}
