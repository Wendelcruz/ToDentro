<?php $title = 'Entrar'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span></a>
    <h1>Entrar</h1>
    <?php if (input('instalado')): ?><div class="flash flash-success">Instalação concluída. Entre com seu acesso de administrador.</div><?php endif; ?>
    <form method="post" action="<?= url('/entrar') ?>" class="form">
        <?= csrf_field() ?>
        <label>E-mail<input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus></label>
        <label>Senha<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn btn-primary btn-block">Entrar</button>
        <a class="small center" href="<?= url('/esqueci-senha') ?>">Esqueci minha senha</a>
    </form>
    <p class="muted center">Ainda não tem conta? <a href="<?= url('/cadastro') ?>">Cadastre-se grátis</a></p>
</main>
