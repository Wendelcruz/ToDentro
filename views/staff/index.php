<?php $title = 'Portaria'; ?>
<section class="narrow">
    <h1>Portaria</h1>
    <p class="muted">Escolha o evento para começar o check-in.</p>
    <div class="list">
        <?php foreach ($events as $ev): ?>
            <a class="list-row big" href="<?= url('/portaria/' . $ev['id']) ?>">
                <span><strong><?= e($ev['title']) ?></strong><small class="muted"><?= e(fmt_date($ev['starts_at'])) ?></small></span>
                <span class="btn btn-primary btn-sm">Abrir</span>
            </a>
        <?php endforeach; ?>
        <?php if (!$events): ?><p class="muted">Nenhum evento publicado nas próximas datas.</p><?php endif; ?>
    </div>
</section>
