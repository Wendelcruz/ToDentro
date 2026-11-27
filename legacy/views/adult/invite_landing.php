<?php $title = 'Convite'; $bodyClass = 'auth-page adult-gate'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span> <em class="prive">Privê +18</em></a>
    <?php if ($valid): ?>
        <h1>Você recebeu um convite</h1>
        <p class="muted">Este link libera a <strong>área exclusiva +18</strong> do Tô Dentro. Ela é separada da área geral, protegida por PIN e só para maiores de 18 anos.</p>
        <div class="form">
            <a class="btn btn-primary btn-block" href="<?= url('/cadastro') ?>">Criar minha conta</a>
            <a class="btn btn-block" href="<?= url('/entrar') ?>">Já tenho conta</a>
        </div>
        <p class="small muted center">Depois de entrar, você cria seu PIN e a área é liberada.</p>
    <?php else: ?>
        <h1>Convite indisponível</h1>
        <p class="muted">Este convite é inválido, expirou ou já foi usado. Peça um novo a quem te convidou.</p>
        <a class="btn btn-block" href="<?= url('/') ?>">Ver eventos da área geral</a>
    <?php endif; ?>
</main>
