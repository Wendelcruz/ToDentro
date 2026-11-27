<?php $title = 'Criar conta'; ?>
<main class="auth-card wide">
    <a href="<?= url('/') ?>" class="brand-lg">Tô <span>Dentro</span></a>
    <h1>Criar conta</h1>
    <?php if ($invite): ?>
        <div class="adult-hint"><span>Depois do cadastro você ativa seu convite para a área exclusiva +18.</span></div>
    <?php else: ?>
        <p class="muted">Grátis. Seus dados são protegidos e nunca aparecem para outros usuários.</p>
    <?php endif; ?>
        <form method="post" action="<?= url('/cadastro') ?>" class="form" autocomplete="on">
            <?= csrf_field() ?>
            <label>Nome completo<input name="name" value="<?= e(old('name')) ?>" autocomplete="name" required></label>
            <div class="grid-2">
                <label>CPF<input name="cpf" value="<?= e(old('cpf')) ?>" inputmode="numeric" placeholder="000.000.000-00" data-mask="cpf" required></label>
                <label>Data de nascimento<input type="date" name="birth_date" value="<?= e(old('birth_date')) ?>" max="<?= date('Y-m-d', strtotime('-18 years')) ?>" required></label>
            </div>
            <div class="grid-2">
                <label>E-mail<input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required></label>
                <label>Celular com DDD<input name="phone" value="<?= e(old('phone')) ?>" inputmode="tel" placeholder="(31) 90000-0000" data-mask="phone" required></label>
            </div>
            <label>Cidade
                <select name="city_id">
                    <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?> / <?= e($c['state']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <div class="grid-2">
                <label>Senha<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
                <label>Repita a senha<input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
            </div>
            <label class="check"><input type="checkbox" name="want_producer" value="1" <?= old('want_producer') ? 'checked' : '' ?>> Sou produtor e quero publicar meus eventos</label>
            <label class="check"><input type="checkbox" name="terms" value="1" required> Tenho 18 anos ou mais e aceito os <a href="<?= url('/termos') ?>" target="_blank">termos de uso</a> e a <a href="<?= url('/privacidade') ?>" target="_blank">política de privacidade</a>.</label>
            <p class="small muted">É preciso ter 18 anos ou mais para criar conta e comprar. Menores podem ir aos eventos da área geral permitidos para a idade deles (veja a classificação de cada evento), com ingresso comprado por um adulto em nome deles.</p>
            <button class="btn btn-primary btn-block">Criar minha conta</button>
        </form>
        <p class="center small">Já tem conta? <a href="<?= url('/entrar') ?>">Entrar</a></p>
</main>
<script src="<?= asset('js/app.js') ?>"></script>
