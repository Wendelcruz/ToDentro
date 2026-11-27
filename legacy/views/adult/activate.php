<?php $title = 'Ativar área exclusiva'; $bodyClass = 'auth-page adult-gate'; ?>
<main class="auth-card">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span> <em class="prive">Privê +18</em></a>
    <?php if ($age === null || $age < 18 || !$u['cpf']): ?>
        <h1>Área indisponível</h1>
        <p class="muted">A área exclusiva é só para maiores de 18 anos com CPF e data de nascimento cadastrados.</p>
        <a class="btn btn-block" href="<?= url('/') ?>">Voltar</a>
    <?php else: ?>
        <h1>Ativar área exclusiva</h1>
        <p class="muted">Use seu código de convite e crie um PIN. O PIN será pedido sempre que você entrar nesta área, mesmo já logado.</p>
        <form method="post" action="<?= url('/privado/ativar') ?>" class="form" autocomplete="off">
            <?= csrf_field() ?>
            <label>Código de convite<input name="code" value="<?= e($code) ?>" required class="code-input"></label>
            <div class="grid-2">
                <label>Crie um PIN (4 a 6 números)<input name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" required></label>
                <label>Repita o PIN<input name="pin2" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" required></label>
            </div>
            <label class="check"><input type="checkbox" name="confirm_adult" value="1" required> Tenho 18 anos ou mais e quero acessar eventos com conteúdo adulto.</label>
            <button class="btn btn-primary btn-block">Ativar</button>
        </form>
        <p class="center small"><a href="<?= url('/') ?>">Voltar para a área geral</a></p>
    <?php endif; ?>
</main>
