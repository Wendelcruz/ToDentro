<?php

namespace App\Payments;

use App\Models\Order;
use App\Support\Br;

/** Modo de teste: nenhum dinheiro real circula. */
final class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulado';
    }

    public function createCharge(Order $order): array
    {
        return [
            'ref' => 'SIM-'.$order->id.'-'.Br::randomCode(6),
            'pay_url' => route('payments.test', $order),
            'split' => (bool) $order->event->producer->asaas_wallet_id,
        ];
    }

    public function refund(Order $order): void
    {
        // nada a fazer no modo de teste
    }
}
