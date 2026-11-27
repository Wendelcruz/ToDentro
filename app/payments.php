<?php
declare(strict_types=1);

/**
 * Pagamentos.
 *
 * O site NUNCA recebe nem guarda número de cartão: o comprador paga numa
 * página hospedada pelo gateway (cartão de crédito, débito ou Pix) e o
 * gateway avisa o site pelo webhook quando o pagamento é confirmado.
 */
interface PaymentGateway
{
    public function name(): string;

    /** @return array{ref:string, pay_url:string, split:bool} */
    public function createCharge(array $order, array $buyer, array $event, array $producer): array;

    public function refund(array $order): void;
}

function gateway(): PaymentGateway
{
    static $gw = null;
    if ($gw) {
        return $gw;
    }
    $gw = match (config('payments.gateway')) {
        'asaas' => new AsaasGateway(config('payments.asaas')),
        default => new SimulatedGateway(),
    };
    return $gw;
}

/** Modo de teste: nenhum dinheiro real circula. */
final class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulado';
    }

    public function createCharge(array $order, array $buyer, array $event, array $producer): array
    {
        return [
            'ref' => 'SIM-' . $order['id'] . '-' . random_code(6),
            'pay_url' => url('/pagamento-teste/' . $order['id']),
            'split' => !empty($producer['asaas_wallet_id']),
        ];
    }

    public function refund(array $order): void
    {
        // nada a fazer no modo de teste
    }
}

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
            throw new RuntimeException('Configure payments.asaas.api_key no config.php');
        }
    }

    public function name(): string
    {
        return 'asaas';
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init(rtrim($this->cfg['base_url'], '/') . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: todentro',
                'access_token: ' . $this->cfg['api_key'],
            ],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException('Falha ao falar com o Asaas: ' . $err);
        }
        $data = json_decode($raw, true) ?? [];
        if ($status >= 400) {
            $msg = $data['errors'][0]['description'] ?? ('HTTP ' . $status);
            error_log("Asaas $method $path -> $status $raw");
            throw new RuntimeException('Asaas: ' . $msg);
        }
        return $data;
    }

    private function customerId(array $buyer): string
    {
        if (!empty($buyer['asaas_customer_id'])) {
            return $buyer['asaas_customer_id'];
        }
        $c = $this->request('POST', '/customers', [
            'name' => $buyer['name'],
            'cpfCnpj' => $buyer['cpf'],
            'email' => $buyer['email'],
            'mobilePhone' => $buyer['phone'] ?: null,
            'notificationDisabled' => true,
        ]);
        update('users', ['asaas_customer_id' => $c['id']], 'id = :id', ['id' => $buyer['id']]);
        return $c['id'];
    }

    public function createCharge(array $order, array $buyer, array $event, array $producer): array
    {
        $body = [
            'customer' => $this->customerId($buyer),
            'billingType' => 'UNDEFINED',
            'value' => $order['total_cents'] / 100,
            'dueDate' => date('Y-m-d', strtotime('+1 day')),
            'description' => mb_substr(config('app_name') . ' - ingresso #' . $order['id'], 0, 120),
            'externalReference' => 'order:' . $order['id'],
            'callback' => [
                'successUrl' => url('/pedido/' . $order['id']),
                'autoRedirect' => true,
            ],
        ];
        $split = false;
        if (!empty($producer['asaas_wallet_id']) && $order['producer_cents'] > 0) {
            $body['split'] = [[
                'walletId' => $producer['asaas_wallet_id'],
                'fixedValue' => $order['producer_cents'] / 100,
            ]];
            $split = true;
        }
        $p = $this->request('POST', '/payments', $body);
        return ['ref' => $p['id'], 'pay_url' => $p['invoiceUrl'], 'split' => $split];
    }

    public function refund(array $order): void
    {
        $this->request('POST', '/payments/' . rawurlencode($order['gateway_ref']) . '/refund', []);
    }
}

/** Webhook do Asaas: /webhook/asaas */
function handle_asaas_webhook(): never
{
    $token = $_SERVER['HTTP_ASAAS_ACCESS_TOKEN'] ?? '';
    $expected = (string) config('payments.asaas.webhook_token');
    if ($expected === '' || !hash_equals($expected, $token)) {
        json_out(['error' => 'unauthorized'], 401);
    }
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true) ?: [];
    $event = $data['event'] ?? '';
    insert('webhook_log', ['gateway' => 'asaas', 'event' => mb_substr($event, 0, 60), 'payload' => $raw, 'created_at' => now()]);

    $ref = $data['payment']['id'] ?? '';
    $order = $ref ? one('SELECT * FROM orders WHERE gateway_ref = ?', [$ref]) : null;
    if ($order) {
        switch ($event) {
            case 'PAYMENT_CONFIRMED':
            case 'PAYMENT_RECEIVED':
                mark_order_paid((int) $order['id']);
                break;
            case 'PAYMENT_REFUNDED':
            case 'PAYMENT_CHARGEBACK_REQUESTED':
                mark_order_refunded((int) $order['id']);
                break;
            case 'PAYMENT_OVERDUE':
            case 'PAYMENT_DELETED':
                if ($order['status'] === 'pending') {
                    update('orders', ['status' => 'cancelled'], 'id = :id', ['id' => $order['id']]);
                }
                break;
        }
    }
    json_out(['received' => true]);
}
