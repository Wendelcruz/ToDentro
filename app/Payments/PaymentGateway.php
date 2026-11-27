<?php

namespace App\Payments;

use App\Models\Order;

/**
 * O site NUNCA recebe nem guarda número de cartão: o comprador paga numa
 * página hospedada pelo gateway (cartão de crédito, débito ou Pix) e o
 * gateway avisa o site pelo webhook quando o pagamento é confirmado.
 */
interface PaymentGateway
{
    public function name(): string;

    /** @return array{ref: string, pay_url: string, split: bool} */
    public function createCharge(Order $order): array;

    public function refund(Order $order): void;
}
