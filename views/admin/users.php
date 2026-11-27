<?php $title = 'Usuários'; ?>
<section class="page-head"><h1>Usuários</h1>
    <form method="get" class="search-row">
        <input name="q" value="<?= e($q) ?>" placeholder="Nome, e-mail ou CPF">
        <select name="filtro">
            <option value="">Todos</option>
            <option value="pedidos" <?= $filter === 'pedidos' ? 'selected' : '' ?>>Pedidos de produtor</option>
            <?php foreach (ROLE_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <button class="btn">Filtrar</button>
    </form>
</section>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Nome</th><th>Contato</th><th>Convidado por</th><th>Perfil</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($users as $x): ?>
    <tr class="<?= $x['status'] === 'blocked' ? 'is-dim' : '' ?>">
        <td><strong><?= e($x['name']) ?></strong><br><small class="muted"><?= $x['birth_date'] ? age_from($x['birth_date']) . ' anos · ' : '' ?><?= e(fmt_cpf($x['cpf'])) ?></small>
            <?php if ($x['producer_request'] && $x['role'] === 'participant'): ?><br><span class="tag tag-warn">quer ser produtor</span><?php endif; ?></td>
        <td class="small"><?= e($x['email']) ?><br><?= e($x['phone']) ?></td>
        <td class="small"><?= e($x['inviter'] ?? '—') ?></td>
        <td><?= e(ROLE_LABELS[$x['role']] ?? $x['role']) ?><?= $x['adult_access'] ? ' <span class="tag tag-adult">+18</span>' : '' ?><?= $x['status'] === 'blocked' ? ' <span class="tag">bloqueado</span>' : '' ?></td>
        <td>
            <?php if ($x['role'] !== 'admin' && $x['role'] !== 'staff'): ?>
            <form method="post" action="<?= url('/admin/usuarios/' . $x['id']) ?>" class="inline-edit">
                <?= csrf_field() ?>
                <select name="role" aria-label="Perfil">
                    <option value="participant" <?= $x['role'] === 'participant' ? 'selected' : '' ?>>Participante</option>
                    <option value="producer" <?= $x['role'] === 'producer' ? 'selected' : '' ?>>Produtor</option>
                </select>
                <select name="status" aria-label="Situação">
                    <option value="active" <?= $x['status'] === 'active' ? 'selected' : '' ?>>Ativo</option>
                    <option value="blocked" <?= $x['status'] === 'blocked' ? 'selected' : '' ?>>Bloqueado</option>
                </select>
                <?php if ($x['role'] === 'producer'): ?><input name="asaas_wallet_id" value="<?= e($x['asaas_wallet_id']) ?>" placeholder="walletId Asaas (split)" aria-label="walletId Asaas"><?php endif; ?>
                <button class="btn btn-sm">Salvar</button>
            </form>
            <?php if ($x['producer_request'] && $x['role'] === 'participant'): ?>
                <form method="post" action="<?= url('/admin/usuarios/' . $x['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="role" value="producer"><button class="btn btn-sm btn-primary">Aprovar produtor</button></form>
                <form method="post" action="<?= url('/admin/usuarios/' . $x['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="reject_request" value="1"><button class="btn btn-sm">Recusar</button></form>
            <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
