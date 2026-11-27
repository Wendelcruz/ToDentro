<?php
declare(strict_types=1);

/* ---------- taxa ---------- */

function platform_fee(int $priceCents): int
{
    if ($priceCents <= 0) {
        return 0;
    }
    $fee = (int) round($priceCents * config('fee.percent', 10) / 100);
    return max($fee, (int) config('fee.min_cents', 0));
}

/** Calcula os valores de um pedido de acordo com quem paga a taxa. */
function order_amounts(int $priceCents, string $feePayer): array
{
    $fee = platform_fee($priceCents);
    if ($feePayer === 'producer') {
        return ['price' => $priceCents, 'fee' => $fee, 'total' => $priceCents, 'producer' => max(0, $priceCents - $fee)];
    }
    return ['price' => $priceCents, 'fee' => $fee, 'total' => $priceCents + $fee, 'producer' => $priceCents];
}

/* ---------- estoque ---------- */

function reserve_cutoff(): string
{
    return date('Y-m-d H:i:s', time() - 60 * (int) config('reserve_minutes', 30));
}

function ticket_type_taken(int $typeId): int
{
    return (int) scalar(
        "SELECT COUNT(*) FROM orders WHERE ticket_type_id = ?
           AND (status = 'paid' OR (status = 'pending' AND created_at > ?))",
        [$typeId, reserve_cutoff()]
    );
}

function ticket_type_available(array $type): int
{
    return max(0, (int) $type['quantity'] - ticket_type_taken((int) $type['id']));
}

/* ---------- pedidos ---------- */

function create_order(array $buyer, array $event, array $type, ?string $partnerName, ?string $partnerCpf): array
{
    $producer = one('SELECT * FROM users WHERE id = ?', [$event['producer_id']]);
    $amounts = order_amounts((int) $type['price_cents'], $event['fee_payer']);

    $orderId = tx(function () use ($buyer, $event, $type, $partnerName, $partnerCpf, $amounts) {
        // trava a linha do tipo de ingresso no MySQL para evitar venda acima do estoque
        if (db_driver() === 'mysql') {
            q('SELECT id FROM ticket_types WHERE id = ? FOR UPDATE', [$type['id']]);
        }
        if (ticket_type_available($type) < 1) {
            throw new RuntimeException('Este ingresso acabou de esgotar.');
        }
        return insert('orders', [
            'user_id' => $buyer['id'],
            'event_id' => $event['id'],
            'ticket_type_id' => $type['id'],
            'status' => 'pending',
            'price_cents' => $amounts['price'],
            'fee_cents' => $amounts['fee'],
            'total_cents' => $amounts['total'],
            'producer_cents' => $amounts['producer'],
            'partner_name' => $partnerName,
            'partner_cpf' => $partnerCpf,
            'gateway' => gateway()->name(),
            'created_at' => now(),
        ]);
    });

    $order = one('SELECT * FROM orders WHERE id = ?', [$orderId]);
    if ($order['total_cents'] === 0) {
        mark_order_paid($orderId);
        return one('SELECT * FROM orders WHERE id = ?', [$orderId]);
    }
    try {
        $charge = gateway()->createCharge($order, $buyer, $event, $producer);
    } catch (Throwable $e) {
        update('orders', ['status' => 'cancelled'], 'id = :id', ['id' => $orderId]);
        throw $e;
    }
    update('orders', [
        'gateway_ref' => $charge['ref'],
        'pay_url' => $charge['pay_url'],
        'split' => $charge['split'] ? 1 : 0,
    ], 'id = :id', ['id' => $orderId]);
    return one('SELECT * FROM orders WHERE id = ?', [$orderId]);
}

/** Confirma o pagamento e emite os ingressos (idempotente). */
function mark_order_paid(int $orderId): void
{
    tx(function () use ($orderId) {
        $o = one('SELECT * FROM orders WHERE id = ?', [$orderId]);
        if (!$o || $o['status'] === 'paid' || $o['status'] === 'refunded') {
            return;
        }
        update('orders', ['status' => 'paid', 'paid_at' => now()], 'id = :id', ['id' => $orderId]);
        $type = one('SELECT * FROM ticket_types WHERE id = ?', [$o['ticket_type_id']]);
        $buyer = one('SELECT * FROM users WHERE id = ?', [$o['user_id']]);
        $holders = [[$buyer['name'], $buyer['cpf']]];
        if ($type['kind'] === 'casal') {
            $holders[] = [$o['partner_name'] ?: 'Acompanhante', $o['partner_cpf']];
        }
        foreach ($holders as [$name, $cpf]) {
            insert('tickets', [
                'order_id' => $orderId,
                'event_id' => $o['event_id'],
                'kind' => $type['kind'],
                'label' => mb_substr(type_label($type), 0, 80),
                'color' => type_color($type),
                'holder_name' => $name,
                'holder_cpf' => $cpf,
                'code' => 'TD' . random_code(14),
                'status' => 'valid',
            ]);
        }
        $ev = one('SELECT title, starts_at, adult FROM events WHERE id = ?', [$o['event_id']]);
        if ($ev['adult']) {
            // discrição: e-mail sem nome do evento
            send_mail(
                $buyer['email'],
                'Seu ingresso está confirmado',
                "Olá, {$buyer['name']}!\n\nPagamento confirmado. Seu ingresso está na sua conta, em Meus ingressos:\n"
                . url('/meus-ingressos') . "\n\n" . config('app_name')
            );
        } else {
            send_mail(
                $buyer['email'],
                'Seu ingresso está garantido: ' . $ev['title'],
                "Olá, {$buyer['name']}!\n\nPagamento confirmado. Seu ingresso para {$ev['title']} ("
                . fmt_date($ev['starts_at']) . ") já está em Meus ingressos:\n" . url('/meus-ingressos')
                . "\n\nApresente o QR Code na entrada.\n\n" . config('app_name')
            );
        }
    });
}

function mark_order_refunded(int $orderId): void
{
    tx(function () use ($orderId) {
        $o = one('SELECT * FROM orders WHERE id = ?', [$orderId]);
        if (!$o || $o['status'] === 'refunded') {
            return;
        }
        update('orders', ['status' => 'refunded', 'refunded_at' => now()], 'id = :id', ['id' => $orderId]);
        q("UPDATE tickets SET status = 'cancelled' WHERE order_id = ?", [$orderId]);
    });
}

/** Direito de arrependimento: até X dias após a compra e antes do início do evento. */
function order_refundable(array $order, array $event): bool
{
    if ($order['status'] !== 'paid' || !$order['paid_at']) {
        return false;
    }
    if (strtotime($event['starts_at']) <= time()) {
        return false;
    }
    if ((int) scalar('SELECT COUNT(*) FROM tickets WHERE order_id = ? AND checked_in_at IS NOT NULL', [$order['id']]) > 0) {
        return false;
    }
    $limit = strtotime($order['paid_at']) + 86400 * (int) config('refund_days', 7);
    return time() <= $limit;
}

function refund_order(array $order): void
{
    if ($order['gateway_ref'] && $order['total_cents'] > 0) {
        gateway()->refund($order);
    }
    mark_order_refunded((int) $order['id']);
}

/* ---------- caixa por evento ---------- */

function event_cash(array $event): array
{
    $r = one(
        "SELECT
            COALESCE(SUM(CASE WHEN status = 'paid' THEN total_cents END), 0) AS gross,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN fee_cents END), 0) AS fees,
            COALESCE(SUM(CASE WHEN status = 'paid' THEN producer_cents END), 0) AS producer,
            COALESCE(SUM(CASE WHEN status = 'paid' AND split = 1 THEN producer_cents END), 0) AS split_paid,
            COALESCE(SUM(CASE WHEN status = 'refunded' THEN total_cents END), 0) AS refunded,
            COUNT(CASE WHEN status = 'paid' THEN 1 END) AS orders_paid
         FROM orders WHERE event_id = ?",
        [$event['id']]
    );
    $payouts = (int) scalar("SELECT COALESCE(SUM(amount_cents),0) FROM payouts WHERE event_id = ? AND status IN ('requested','paid')", [$event['id']]);
    $paidOut = (int) scalar("SELECT COALESCE(SUM(amount_cents),0) FROM payouts WHERE event_id = ? AND status = 'paid'", [$event['id']]);
    $held = (int) $r['producer'] - (int) $r['split_paid'];
    $releaseAt = strtotime($event['ends_at']) + 86400 * (int) config('release_days', 2);
    return [
        'gross' => (int) $r['gross'],
        'fees' => (int) $r['fees'],
        'producer' => (int) $r['producer'],
        'split_paid' => (int) $r['split_paid'],
        'refunded' => (int) $r['refunded'],
        'orders_paid' => (int) $r['orders_paid'],
        'held' => $held,
        'payouts' => $payouts,
        'paid_out' => $paidOut,
        'available' => max(0, $held - $payouts),
        'release_at' => date('Y-m-d H:i:s', $releaseAt),
        'released' => time() >= $releaseAt,
    ];
}

/* ---------- convites ---------- */

function find_valid_invite(string $code): ?array
{
    $inv = one('SELECT * FROM invites WHERE code = ?', [strtoupper(trim($code))]);
    if (!$inv) {
        return null;
    }
    if ($inv['uses'] >= $inv['max_uses']) {
        return null;
    }
    if ($inv['expires_at'] && strtotime($inv['expires_at']) < time()) {
        return null;
    }
    return $inv;
}

function create_invite(int $creatorId, int $maxUses, ?string $expiresAt, ?string $note): array
{
    do {
        $code = random_code(8);
    } while (scalar('SELECT COUNT(*) FROM invites WHERE code = ?', [$code]));
    $id = insert('invites', [
        'code' => $code,
        'created_by' => $creatorId,
        'max_uses' => max(1, min(1000, $maxUses)),
        'uses' => 0,
        'expires_at' => $expiresAt,
        'note' => $note ? mb_substr($note, 0, 160) : null,
        'created_at' => now(),
    ]);
    return one('SELECT * FROM invites WHERE id = ?', [$id]);
}

/* ---------- eventos ---------- */

function event_url(array $ev): string
{
    $prefix = !empty($ev['adult']) ? '/privado/evento/' : '/evento/';
    return url($prefix . $ev['id'] . '-' . $ev['slug']);
}

function event_cover(array $ev): string
{
    return $ev['cover'] ? upload_url($ev['cover']) : asset('img/cover-default.svg');
}

function user_has_ticket(int $userId, int $eventId): bool
{
    return (bool) scalar("SELECT COUNT(*) FROM orders WHERE user_id = ? AND event_id = ? AND status = 'paid'", [$userId, $eventId]);
}

function event_min_price(int $eventId): ?int
{
    $v = scalar('SELECT MIN(price_cents) FROM ticket_types WHERE event_id = ? AND active = 1', [$eventId]);
    return $v === null ? null : (int) $v;
}
