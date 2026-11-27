<?php $title = 'Convites'; ?>
<section class="narrow">
    <h1>Convites para a área +18</h1>
    <p class="muted">A área geral é aberta a todos. A <strong>área exclusiva +18</strong> só abre com um destes links: a pessoa cria a conta (18+), usa o convite e cria um PIN. <?= $members ?> pessoa(s) entraram pelos seus convites.</p>
    <form method="post" action="<?= url('/produtor/convites') ?>" class="form card">
        <?= csrf_field() ?>
        <div class="grid-3">
            <label>Quantas pessoas podem usar<input type="number" name="max_uses" min="1" max="1000" value="1"></label>
            <label>Validade
                <select name="days"><option value="7">7 dias</option><option value="30" selected>30 dias</option><option value="0">Sem validade</option></select>
            </label>
            <label>Anotação (só você vê)<input name="note" maxlength="160" placeholder="Ex.: lista VIP"></label>
        </div>
        <button class="btn btn-primary">Gerar convite</button>
    </form>
    <div class="list">
    <?php foreach ($invites as $i):
        $link = url('/convite/' . $i['code']);
        $expired = $i['expires_at'] && strtotime($i['expires_at']) < time();
        $full = $i['uses'] >= $i['max_uses']; ?>
        <div class="list-row <?= $expired || $full ? 'is-dim' : '' ?>">
            <span><strong class="code"><?= e($i['code']) ?></strong>
                <small class="muted"><?= (int) $i['uses'] ?>/<?= (int) $i['max_uses'] ?> usos<?= $i['expires_at'] ? ' · até ' . date('d/m', strtotime($i['expires_at'])) : '' ?><?= $i['note'] ? ' · ' . e($i['note']) : '' ?></small></span>
            <?php if (!$expired && !$full): ?>
            <span class="actions">
                <button class="btn btn-sm" type="button" data-copy="<?= e($link) ?>">Copiar link</button>
                <a class="btn btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Seu convite exclusivo do Tô Dentro: ' . $link) ?>">WhatsApp</a>
            </span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
</section>
<script src="<?= asset('js/app.js') ?>"></script>
