<?php $title = 'Área exclusiva'; $bodyClass = 'auth-page adult-gate'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span> <em class="prive">Privê +18</em></a>
    <h1>Área exclusiva</h1>
    <p class="muted">Esta área é separada do resto do site e só abre para maiores de 18 anos que receberam um convite. Entre ou crie sua conta para continuar.</p>
    <div class="form">
        <a class="btn btn-primary btn-block" href="<?= url('/entrar') ?>">Entrar</a>
        <a class="btn btn-block" href="<?= url('/cadastro') ?>">Criar conta</a>
    </div>
    <p class="center small"><a href="<?= url('/') ?>">Voltar para a área geral</a></p>
</main>
