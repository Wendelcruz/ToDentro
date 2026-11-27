<section class="empty">
    <div class="empty-code"><?= e($code) ?></div>
    <h1><?= e($title) ?></h1>
    <?php if ($message): ?><p class="muted"><?= e($message) ?></p><?php endif; ?>
    <a class="btn" href="<?= url('/') ?>">Voltar ao início</a>
</section>
