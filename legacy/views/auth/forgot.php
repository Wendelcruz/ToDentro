<?php $title = 'Esqueci minha senha'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span></a>
    <h1>Esqueci minha senha</h1>
    <p class="muted">Informe seu e-mail e enviaremos um link para criar uma nova senha.</p>
    <form method="post" action="<?= url('/esqueci-senha') ?>" class="form">
        <?= csrf_field() ?>
        <label>E-mail<input type="email" name="email" required autofocus></label>
        <button class="btn btn-primary btn-block">Enviar link</button>
    </form>
    <p class="center"><a href="<?= url('/entrar') ?>">Voltar</a></p>
</main>
