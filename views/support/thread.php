<?php $title = $t['subject']; $me = uid(); ?>
<section class="narrow">
    <a href="<?= url('/suporte') ?>" class="small">← Suporte</a>
    <h1><?= e($t['subject']) ?></h1>
    <?php if ($t['event_title']): ?><p class="muted">Evento: <?= e($t['event_title']) ?></p><?php endif; ?>
    <div class="chat">
        <?php foreach ($messages as $m): ?>
        <div class="msg <?= (int) $m['user_id'] === $me ? 'mine' : '' ?>">
            <small><?= e($m['name']) ?><?= $m['role'] === 'admin' ? ' · Equipe Tô Dentro' : ($m['role'] === 'producer' ? ' · Produtor' : '') ?> · <?= e(fmt_datetime_short($m['created_at'])) ?></small>
            <p><?= nl2br(e($m['body'])) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($t['status'] !== 'closed'): ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Responder<textarea name="body" rows="3" required></textarea></label>
        <div class="row-between">
            <button class="btn btn-primary">Enviar</button>
        </div>
    </form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="close" value="1"><button class="linklike small">Encerrar chamado</button></form>
    <?php else: ?>
        <p class="muted">Chamado encerrado.</p>
    <?php endif; ?>
</section>
