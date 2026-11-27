<?php $title = 'Minha conta'; ?>
<section class="narrow">
    <h1>Minha conta</h1>
    <form method="post" action="<?= url('/conta') ?>" class="form card">
        <?= csrf_field() ?>
        <label>Nome completo<input name="name" value="<?= e($u['name']) ?>" required></label>
        <div class="grid-2">
            <label>E-mail<input value="<?= e($u['email']) ?>" disabled></label>
            <label>CPF
                <?php if ($u['cpf']): ?><input value="<?= e(fmt_cpf($u['cpf'])) ?>" disabled>
                <?php else: ?><input name="cpf" inputmode="numeric" data-mask="cpf" placeholder="000.000.000-00"><?php endif; ?>
            </label>
        </div>
        <div class="grid-2">
            <label>Celular<input name="phone" value="<?= e($u['phone']) ?>" data-mask="phone" inputmode="tel"></label>
            <label>Cidade
                <select name="city_id"><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $u['city_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
            </label>
        </div>
        <?php if (!in_array($u['role'], ['producer', 'admin'], true)): ?>
            <label class="check"><input type="checkbox" name="want_producer" value="1" <?= $u['producer_request'] ? 'checked' : '' ?>> Sou produtor e quero publicar eventos <?= $u['producer_request'] ? '<span class="tag">pedido em análise</span>' : '' ?></label>
        <?php endif; ?>
        <fieldset>
            <legend>Trocar senha</legend>
            <div class="grid-2">
                <label>Senha atual<input type="password" name="password" autocomplete="current-password"></label>
                <label>Nova senha<input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
            </div>
        </fieldset>
        <button class="btn btn-primary">Salvar</button>
    </form>

    <?php if ($u['adult_access']): ?>
    <details class="card">
        <summary><strong>Área exclusiva +18</strong> <span class="tag tag-adult">ativa</span></summary>
        <form method="post" action="<?= url('/privado/trocar-pin') ?>" class="form">
            <?= csrf_field() ?>
            <p class="small muted">Esqueceu o PIN? Crie um novo confirmando a senha da conta.</p>
            <div class="grid-3">
                <label>Senha da conta<input type="password" name="password" required></label>
                <label>Novo PIN<input type="password" name="pin" inputmode="numeric" pattern="\d{4,6}" maxlength="6" required></label>
                <label>Repita o PIN<input type="password" name="pin2" inputmode="numeric" pattern="\d{4,6}" maxlength="6" required></label>
            </div>
            <button class="btn">Trocar PIN</button>
        </form>
        <form method="post" action="<?= url('/privado/sair-da-area') ?>"><?= csrf_field() ?><button class="linklike small">Remover meu acesso à área +18</button></form>
    </details>
    <?php endif; ?>

    <details class="danger-zone">
        <summary>Excluir minha conta</summary>
        <p class="small">Seus dados pessoais serão apagados. O histórico de pedidos é mantido sem identificação, como exige a lei fiscal.</p>
        <form method="post" action="<?= url('/conta/excluir') ?>" class="form">
            <?= csrf_field() ?>
            <label>Confirme sua senha<input type="password" name="password" required></label>
            <button class="btn btn-danger">Excluir definitivamente</button>
        </form>
    </details>
</section>
<script src="<?= asset('js/app.js') ?>"></script>
