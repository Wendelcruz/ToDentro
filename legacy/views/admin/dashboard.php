<?php $title = 'Administração'; $labels = ['draft' => 'Rascunho', 'published' => 'Publicado', 'cancelled' => 'Cancelado']; ?>
<section class="page-head"><div><p class="eyebrow">Administração</p><h1>Visão geral</h1></div>
    <span class="tag"><?= gateway()->name() === 'simulado' ? 'Pagamentos em MODO DE TESTE' : 'Pagamentos: Asaas' ?></span></section>
<div class="stats">
    <div class="stat"><span>Membros</span><strong><?= $stats['members'] ?></strong></div>
    <div class="stat"><span>Produtores</span><strong><?= $stats['producers'] ?></strong></div>
    <div class="stat"><span>Eventos ativos</span><strong><?= $stats['events'] ?></strong></div>
    <div class="stat"><span>Vendas totais</span><strong><?= money($stats['gross']) ?></strong></div>
    <div class="stat"><span>Receita de taxas</span><strong><?= money($stats['fees']) ?></strong></div>
</div>
<div class="todo">
    <a class="todo-item <?= $stats['requests'] ? 'hot' : '' ?>" href="<?= url('/admin/usuarios?filtro=pedidos') ?>"><strong><?= $stats['requests'] ?></strong> pedido(s) para virar produtor</a>
    <a class="todo-item <?= $stats['payouts'] ? 'hot' : '' ?>" href="<?= url('/admin/repasses') ?>"><strong><?= $stats['payouts'] ?></strong> repasse(s) para pagar</a>
    <a class="todo-item <?= $stats['support'] ? 'hot' : '' ?>" href="<?= url('/suporte') ?>"><strong><?= $stats['support'] ?></strong> chamado(s) abertos</a>
</div>
<h2>Eventos</h2>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Evento</th><th>Produtor</th><th>Data</th><th>Status</th><th class="num">Caixa</th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): $c = event_cash($ev); ?>
        <tr>
            <td><a href="<?= url('/produtor/eventos/' . $ev['id']) ?>"><?= e($ev['title']) ?></a> <?= $ev['adult'] ? '<span class="tag tag-adult">+18</span>' : '' ?><br><small class="muted"><?= e($ev['city_name']) ?></small></td>
            <td><?= e($ev['producer_name']) ?></td>
            <td><?= e(fmt_date($ev['starts_at'])) ?></td>
            <td><span class="status status-<?= e($ev['status']) ?>"><?= e($labels[$ev['status']]) ?></span></td>
            <td class="num"><?= money($c['gross']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
