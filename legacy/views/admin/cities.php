<?php $title = 'Cidades e regiões'; ?>
<section class="narrow">
    <h1>Cidades e regiões</h1>
    <p class="muted">Só cidades ativas aparecem para os membros. Lance uma cidade por vez.</p>
    <?php foreach ($cities as $c): ?>
    <div class="card">
        <div class="row-between">
            <h2><?= e($c['name']) ?> / <?= e($c['state']) ?> <?= $c['active'] ? '<span class="status status-paid">Ativa</span>' : '<span class="status status-draft">Inativa</span>' ?></h2>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="toggle" value="<?= $c['id'] ?>"><button class="btn btn-sm"><?= $c['active'] ? 'Desativar' : 'Ativar' ?></button></form>
        </div>
        <div class="list">
            <?php foreach ($c['regions'] as $r): ?>
            <div class="list-row"><span><?= e($r['name']) ?></span>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="remove_region" value="<?= $r['id'] ?>"><button class="linklike small">remover</button></form></div>
            <?php endforeach; ?>
        </div>
        <form method="post" class="manual-row"><?= csrf_field() ?><input type="hidden" name="city_id" value="<?= $c['id'] ?>"><input name="region" placeholder="Nova região"><button class="btn btn-sm">Adicionar</button></form>
    </div>
    <?php endforeach; ?>
    <form method="post" class="form card"><?= csrf_field() ?>
        <h2>Nova cidade</h2>
        <div class="grid-2"><label>Nome<input name="name" required></label><label>UF<input name="state" maxlength="2" required></label></div>
        <button class="btn">Adicionar cidade</button>
    </form>
</section>
