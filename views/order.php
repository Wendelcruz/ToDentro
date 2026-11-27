<?php
$title = 'Pedido #' . $o['id'];
$labels = ['pending' => 'Aguardando pagamento', 'paid' => 'Pago', 'refunded' => 'Reembolsado', 'cancelled' => 'Cancelado'];
?>
<section class="narrow">
    <p class="eyebrow">Pedido #<?= $o['id'] ?></p>
    <h1><?= e($ev['title']) ?></h1>
    <p class="muted"><?= e(fmt_date($ev['starts_at'])) ?></p>

    <div class="card">
        <div class="row-between">
            <span><?= type_badge($type) ?> <?= $type['kind'] === 'geral' ? '' : e($type['name']) ?></span>
            <span class="status status-<?= e($o['status']) ?>"><?= e($labels[$o['status']] ?? $o['status']) ?></span>
        </div>
        <dl class="summary">
            <div><dt>Ingresso</dt><dd><?= money((int) $o['price_cents']) ?></dd></div>
            <?php if ($o['total_cents'] > $o['price_cents']): ?><div><dt>Taxa de serviço</dt><dd><?= money((int) ($o['total_cents'] - $o['price_cents'])) ?></dd></div><?php endif; ?>
            <div class="total"><dt>Total</dt><dd><?= money((int) $o['total_cents']) ?></dd></div>
        </dl>

        <?php if ($o['status'] === 'pending'): ?>
            <a class="btn btn-primary btn-block" href="<?= e($o['pay_url']) ?>">Ir para o pagamento</a>
            <p class="small muted center">Seu ingresso fica reservado por <?= (int) config('reserve_minutes', 30) ?> minutos. Esta página atualiza quando o pagamento for confirmado.</p>
            <script>setTimeout(() => location.reload(), 15000);</script>
        <?php endif; ?>
    </div>

    <?php if ($o['status'] === 'paid'): ?>
        <h2>Seus ingressos</h2>
        <div class="ticket-list">
            <?php foreach ($tickets as $t): ?>
                <a class="ticket-row" style="border-left:4px solid <?= e($t['color']) ?>" href="<?= url('/ingresso/' . $t['code']) ?>">
                    <span><strong><?= e($t['holder_name']) ?></strong><small class="muted"><?= e($t['label']) ?></small></span>
                    <span class="btn btn-sm">Ver QR Code</span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php if ($refundable): ?>
            <details class="danger-zone">
                <summary>Desistir da compra</summary>
                <p class="small">Você está dentro do prazo de <?= (int) config('refund_days', 7) ?> dias. O valor total de <?= money((int) $o['total_cents']) ?>, incluindo a taxa, será devolvido pela mesma forma de pagamento e os ingressos serão cancelados.</p>
                <form method="post" action="<?= url('/pedido/' . $o['id'] . '/cancelar') ?>"><?= csrf_field() ?><button class="btn btn-danger">Confirmar cancelamento</button></form>
            </details>
        <?php endif; ?>
    <?php endif; ?>
    <p><a href="<?= url('/suporte?evento=' . $ev['id']) ?>">Precisa de ajuda com este pedido?</a></p>
</section>
