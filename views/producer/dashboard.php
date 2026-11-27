<?php $title = 'Meus eventos'; $labels = ['draft' => 'Rascunho', 'published' => 'Publicado', 'cancelled' => 'Cancelado']; ?>
<section class="page-head">
    <div><p class="eyebrow">Painel do produtor</p><h1>Meus eventos</h1></div>
    <a class="btn btn-primary" href="<?= url('/produtor/eventos/novo') ?>">+ Novo evento</a>
</section>

<div class="stats">
    <div class="stat"><span>Vendido (bruto)</span><strong><?= money($totals['gross']) ?></strong></div>
    <div class="stat"><span>Sua parte</span><strong><?= money($totals['producer']) ?></strong></div>
    <div class="stat"><span>Disponível para repasse</span><strong><?= money($totals['available']) ?></strong></div>
</div>

<?php if (!$u['pix_key'] && $u['role'] === 'producer'): ?>
    <div class="flash flash-info">Cadastre sua chave Pix em <a href="<?= url('/produtor/financeiro') ?>">Financeiro</a> para receber os repasses.</div>
<?php endif; ?>

<?php if (!$events): ?>
    <section class="empty"><h2>Crie seu primeiro evento</h2><p class="muted">Cadastre fotos, endereço e os ingressos Casal, Solteiro e Solteira.</p><a class="btn btn-primary" href="<?= url('/produtor/eventos/novo') ?>">Criar evento</a></section>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Evento</th><th>Data</th><th>Status</th><th class="num">Ingressos</th><th class="num">Entradas</th><th class="num">Caixa do evento</th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
        <tr>
            <td><a href="<?= url('/produtor/eventos/' . $ev['id']) ?>"><strong><?= e($ev['title']) ?></strong></a> <?= $ev['adult'] ? '<span class="tag tag-adult">+18</span>' : '' ?><br><small class="muted"><?= e($ev['city_name']) ?></small></td>
            <td><?= e(fmt_date($ev['starts_at'])) ?></td>
            <td><span class="status status-<?= e($ev['status']) ?>"><?= e($labels[$ev['status']] ?? $ev['status']) ?></span></td>
            <td class="num"><?= (int) $ev['tickets_sold'] ?></td>
            <td class="num"><?= (int) $ev['checked_in'] ?></td>
            <td class="num"><?= money($ev['cash']['producer']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
