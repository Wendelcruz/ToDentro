<?php $title = 'Repasses'; $labels = ['requested' => 'Solicitado', 'paid' => 'Pago', 'rejected' => 'Recusado']; ?>
<h1>Repasses aos produtores</h1>
<p class="muted">Faça o Pix pelo banco ou pelo Asaas e marque como pago aqui, anotando o ID da transação.</p>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Produtor</th><th>Evento</th><th class="num">Valor</th><th>Chave Pix</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payouts as $p): ?>
    <tr>
        <td><?= e($p['producer_name']) ?><br><small class="muted"><?= e($p['email']) ?></small></td>
        <td><?= e($p['title']) ?><br><small class="muted">terminou <?= e(fmt_datetime_short($p['ends_at'])) ?></small></td>
        <td class="num"><strong><?= money((int) $p['amount_cents']) ?></strong></td>
        <td class="small"><?= e($p['pix_key']) ?></td>
        <td><span class="status status-<?= e($p['status']) ?>"><?= $labels[$p['status']] ?></span><?= $p['note'] ? '<br><small class="muted">' . e($p['note']) . '</small>' : '' ?></td>
        <td>
            <?php if ($p['status'] === 'requested'): ?>
            <form method="post" action="<?= url('/admin/repasses/' . $p['id']) ?>" class="inline-edit">
                <?= csrf_field() ?>
                <input name="note" placeholder="ID do Pix / observação">
                <button class="btn btn-sm btn-primary" name="action" value="paid">Marcar pago</button>
                <button class="btn btn-sm" name="action" value="reject">Recusar</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$payouts): ?><tr><td colspan="6" class="muted">Nenhum repasse.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
