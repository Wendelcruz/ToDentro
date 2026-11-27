<?php $title = 'Equipe'; ?>
<section class="narrow">
    <h1>Equipe de portaria</h1>
    <p class="muted">Quem trabalha na entrada recebe um login próprio. Ele só consegue fazer check-in nos seus eventos e não vê vendas nem valores.</p>
    <form method="post" action="<?= url('/produtor/equipe') ?>" class="form card">
        <?= csrf_field() ?>
        <div class="grid-3">
            <label>Nome<input name="name" required></label>
            <label>E-mail de acesso<input type="email" name="email" required></label>
            <label>Senha<input name="password" minlength="8" required></label>
        </div>
        <button class="btn btn-primary">Criar acesso</button>
    </form>
    <div class="list">
        <?php foreach ($staff as $s): ?>
        <div class="list-row"><span><strong><?= e($s['name']) ?></strong><small class="muted"><?= e($s['email']) ?></small></span>
            <form method="post" action="<?= url('/produtor/equipe/' . $s['id'] . '/remover') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Remover</button></form></div>
        <?php endforeach; ?>
        <?php if (!$staff): ?><p class="muted">Nenhum operador ainda.</p><?php endif; ?>
    </div>
</section>
