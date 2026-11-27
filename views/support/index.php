<?php
$title = 'Suporte';
$labels = ['open' => 'Aberto', 'answered' => 'Respondido', 'closed' => 'Encerrado'];
$u = user();
?>
<section class="narrow">
    <h1>Suporte</h1>
    <?php if (!in_array($u['role'], ['admin'], true)): ?>
    <details class="card" <?= $preEvent || !$threads ? 'open' : '' ?>>
        <summary><strong>Abrir um chamado</strong></summary>
        <form method="post" action="<?= url('/suporte') ?>" class="form">
            <?= csrf_field() ?>
            <?php if ($myEvents): ?>
            <label>Sobre qual evento?
                <select name="event_id">
                    <option value="">Assunto geral (vai para a equipe Tô Dentro)</option>
                    <?php foreach ($myEvents as $me): ?><option value="<?= $me['id'] ?>" <?= $preEvent === (int) $me['id'] ? 'selected' : '' ?>><?= e($me['title']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
            <label>Assunto<input name="subject" maxlength="160" required></label>
            <label>Mensagem<textarea name="body" rows="5" required></textarea></label>
            <p class="small muted">Chamados sobre um evento são respondidos pelo produtor. A equipe Tô Dentro acompanha todos.</p>
            <button class="btn btn-primary">Enviar</button>
        </form>
    </details>
    <?php endif; ?>

    <h2><?= $u['role'] === 'participant' ? 'Meus chamados' : 'Chamados' ?></h2>
    <?php if (!$threads): ?><p class="muted">Nenhum chamado.</p><?php endif; ?>
    <div class="list">
        <?php foreach ($threads as $t): ?>
        <a class="list-row" href="<?= url('/suporte/' . $t['id']) ?>">
            <span><strong><?= e($t['subject']) ?></strong>
                <small class="muted"><?= e($t['user_name']) ?><?= $t['event_title'] ? ' · ' . e($t['event_title']) : '' ?> · <?= e(fmt_datetime_short($t['updated_at'])) ?></small></span>
            <span class="status status-<?= e($t['status']) ?>"><?= e($labels[$t['status']] ?? $t['status']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
