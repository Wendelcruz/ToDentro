<?php $title = 'PIN'; $bodyClass = 'auth-page adult-gate'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span> <em class="prive">Privê +18</em></a>
    <h1>Digite seu PIN</h1>
    <p class="muted">Por segurança, a área exclusiva pede o PIN a cada acesso.</p>
    <form method="post" action="<?= url('/privado/pin') ?>" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <input name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" class="pin-input" aria-label="PIN" required autofocus>
        <button class="btn btn-primary btn-block">Entrar na área</button>
    </form>
    <p class="center small">Esqueceu o PIN? Troque em <a href="<?= url('/conta') ?>">Minha conta</a> usando sua senha.</p>
    <p class="center small"><a href="<?= url('/') ?>">Voltar para a área geral</a></p>
</main>
