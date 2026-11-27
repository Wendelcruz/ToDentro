<?php
$title = 'Ingresso';
$bodyClass = 'ticket-page';
$valid = $t['order_status'] === 'paid' && $t['status'] === 'valid';
?>
<main class="ticket-full" style="--kind: <?= e($t['color']) ?>">
    <a class="ticket-back" href="<?= url('/meus-ingressos') ?>">← Meus ingressos</a>
    <div class="ticket-card">
        <div class="ticket-band" style="color: <?= text_on($t['color']) ?>"><?= e(mb_strtoupper($t['label'])) ?></div>
        <div class="ticket-content">
            <p class="eyebrow">Tô Dentro</p>
            <h1><?= e($t['title']) ?></h1>
            <p class="muted"><?= e(fmt_date($t['starts_at'])) ?></p>
            <?php if ($valid && !$t['checked_in_at']): ?>
                <div class="qr-wrap"><canvas id="qr" data-code="<?= e($t['code']) ?>" width="260" height="260" aria-label="QR Code do ingresso"></canvas></div>
            <?php elseif ($t['checked_in_at']): ?>
                <div class="ticket-state">Entrada registrada às <?= date('H:i', strtotime($t['checked_in_at'])) ?></div>
            <?php else: ?>
                <div class="ticket-state bad">Ingresso cancelado</div>
            <?php endif; ?>
            <p class="holder"><?= e($t['holder_name']) ?></p>
            <p class="code"><?= e(chunk_split($t['code'], 4, ' ')) ?></p>
            <p class="small muted">Aumente o brilho da tela. Pode ser pedido documento com foto.</p>
        </div>
    </div>
</main>
<script src="<?= asset('js/qrcode.js') ?>"></script>
<script>
(function () {
    var c = document.getElementById('qr');
    if (!c) return;
    TDQR.draw(c, c.dataset.code);
})();
</script>
