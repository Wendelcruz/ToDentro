<?php
$title = 'Meus ingressos';
$upcoming = array_filter($orders, fn($o) => strtotime($o['ends_at']) >= time());
$past = array_filter($orders, fn($o) => strtotime($o['ends_at']) < time());
$labels = ['pending' => 'Aguardando pagamento', 'paid' => 'Pago', 'refunded' => 'Reembolsado'];
?>
<h1>Meus ingressos</h1>

<?php if ($announcements): ?>
<section class="card announcements">
    <h2>Avisos recentes</h2>
    <?php foreach (array_slice($announcements, 0, 3) as $a): ?>
        <div class="announcement"><strong><?= e($a['title']) ?></strong><p><?= nl2br(e($a['body'])) ?></p><small class="muted"><?= e(fmt_datetime_short($a['created_at'])) ?></small></div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($hiddenAdult): ?>
<div class="adult-hint">
    <span>Você tem <?= $hiddenAdult ?> ingresso(s) na área exclusiva +18.</span>
    <a class="btn btn-sm" href="<?= url('/privado') ?>">Desbloquear com PIN</a>
</div>
<?php endif; ?>

<?php if (!$orders && !$hiddenAdult): ?>
    <section class="empty"><h2>Nenhum ingresso ainda</h2><p class="muted">Quando você comprar, seus QR Codes aparecem aqui.</p><a class="btn btn-primary" href="<?= url('/') ?>">Ver eventos</a></section>
<?php endif; ?>

<?php foreach (['Próximos' => $upcoming, 'Anteriores' => $past] as $label => $list): if (!$list) continue; ?>
<h2><?= $label ?></h2>
<div class="orders">
    <?php foreach ($list as $o): ?>
    <div class="order-card <?= $o['status'] !== 'paid' ? 'is-dim' : '' ?>">
        <div class="order-head">
            <div>
                <?php if ($o['adult']): ?><span class="tag tag-adult">+18</span> <?php endif; ?><a href="<?= e(event_url(['id' => $o['event_id'], 'slug' => $o['slug'], 'adult' => $o['adult']])) ?>"><strong><?= e($o['title']) ?></strong></a>
                <p class="small muted"><?= e(fmt_date($o['starts_at'])) ?></p>
            </div>
            <span class="status status-<?= e($o['status']) ?>"><?= e($labels[$o['status']] ?? $o['status']) ?></span>
        </div>
        <?php if ($o['status'] === 'paid'): ?>
            <?php foreach ($tickets[$o['id']] as $t): ?>
                <a class="ticket-row" style="border-left:4px solid <?= e($t['color']) ?>" href="<?= url('/ingresso/' . $t['code']) ?>">
                    <span><strong><?= e($t['holder_name']) ?></strong><small class="muted"><?= e($t['label']) ?><?= $t['checked_in_at'] ? ' · entrou às ' . date('H:i', strtotime($t['checked_in_at'])) : '' ?></small></span>
                    <span class="btn btn-sm">QR Code</span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
        <a class="small" href="<?= url('/pedido/' . $o['id']) ?>">Detalhes do pedido</a>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
