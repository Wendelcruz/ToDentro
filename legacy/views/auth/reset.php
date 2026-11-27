<?php $title = 'Nova senha'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span></a>
    <h1>Criar nova senha</h1>
    <form method="post" action="<?= url('/redefinir-senha/' . $token) ?>" class="form">
        <?= csrf_field() ?>
        <label>Nova senha<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <label>Repita a nova senha<input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
        <button class="btn btn-primary btn-block">Salvar senha</button>
    </form>
</main>
