<?php
$title = $ev ? 'Editar evento' : 'Novo evento';
$v = fn($k, $d = '') => old($k, $ev[$k] ?? $d);
$dt = fn($k) => ($x = old($k, $ev[$k] ?? '')) ? date('Y-m-d\TH:i', strtotime(str_replace('T', ' ', $x))) : '';
$action = $ev ? url('/produtor/eventos/' . $ev['id'] . '/editar') : url('/produtor/eventos/novo');
$cityId = (int) $v('city_id', $cities[0]['id'] ?? 0);
?>
<section class="narrow">
    <?php if ($ev): ?><a class="small" href="<?= url('/produtor/eventos/' . $ev['id']) ?>">← Voltar ao evento</a><?php endif; ?>
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="form card">
        <?= csrf_field() ?>
        <?php $locked = $ev && scalar('SELECT COUNT(*) FROM ticket_types WHERE event_id = ?', [$ev['id']]); ?>
        <fieldset class="area-pick">
            <legend>Onde o evento aparece</legend>
            <label class="check"><input type="radio" name="adult" value="0" <?= !$v('adult', 0) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> <span><strong>Área geral</strong><br><small class="muted">Aberta a todos. Você cria os tipos de ingresso que quiser (Inteira, Meia-entrada, VIP...).</small></span></label>
            <label class="check"><input type="radio" name="adult" value="1" <?= $v('adult', 0) ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>> <span><strong>Área exclusiva +18</strong><br><small class="muted">Só para convidados com PIN. Ingressos Casal, Solteiro e Solteira.</small></span></label>
            <?php if ($locked): ?><input type="hidden" name="adult" value="<?= (int) $ev['adult'] ?>"><p class="small muted">A área não pode mudar depois que os ingressos foram cadastrados.</p><?php endif; ?>
        </fieldset>
        <label>Nome do evento<input name="title" value="<?= e($v('title')) ?>" maxlength="160" required></label>
        <div class="grid-2">
            <label>Início<input type="datetime-local" name="starts_at" value="<?= e($dt('starts_at')) ?>" required></label>
            <label>Término<input type="datetime-local" name="ends_at" value="<?= e($dt('ends_at')) ?>" required></label>
        </div>
        <label class="age-field">Classificação indicativa (área geral)
            <select name="min_age"><?php foreach (AGE_RATINGS as $k => $l): ?><option value="<?= $k ?>" <?= (int) $v('min_age', 0) === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        </label>
        <label>Descrição<textarea name="description" rows="6" placeholder="Atrações, dress code, regras da casa, o que está incluso..."><?= e($v('description')) ?></textarea></label>

        <fieldset>
            <legend>Local</legend>
            <div class="grid-2">
                <label>Cidade
                    <select name="city_id" id="city_id">
                        <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $cityId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> / <?= e($c['state']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Região
                    <select name="region_id" id="region_id">
                        <option value="">—</option>
                        <?php foreach ($regions as $r): ?><option value="<?= $r['id'] ?>" data-city="<?= $r['city_id'] ?>" <?= (int) $v('region_id') === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>Bairro (aparece para todos)<input name="neighborhood" value="<?= e($v('neighborhood')) ?>" maxlength="120" placeholder="Ex.: Savassi"></label>
            <label>Endereço completo<input name="address" value="<?= e($v('address')) ?>" maxlength="255" required placeholder="Rua, número, complemento"></label>
            <label class="check"><input type="checkbox" name="address_hidden" value="1" <?= $v('address_hidden', 1) ? 'checked' : '' ?>> Mostrar o endereço completo só para quem comprou</label>
        </fieldset>

        <label>Links (um por linha: Instagram, playlist, vídeo...)<textarea name="links" rows="3" placeholder="https://instagram.com/..."><?= e($v('links')) ?></textarea></label>

        <label>Foto de capa (JPG, PNG ou WEBP)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($ev && $ev['cover']): ?><img class="cover-preview" src="<?= e(upload_url($ev['cover'])) ?>" alt=""><?php endif; ?>

        <fieldset>
            <legend>Taxa de serviço (<?= rtrim(rtrim(number_format((float) config('fee.percent'), 2, ',', ''), '0'), ',') ?>%, mín. <?= money((int) config('fee.min_cents')) ?>)</legend>
            <label class="check"><input type="radio" name="fee_payer" value="buyer" <?= $v('fee_payer', 'buyer') === 'buyer' ? 'checked' : '' ?>> Repassar ao comprador (soma ao preço)</label>
            <label class="check"><input type="radio" name="fee_payer" value="producer" <?= $v('fee_payer') === 'producer' ? 'checked' : '' ?>> Absorver (desconta da minha parte)</label>
        </fieldset>
        <button class="btn btn-primary btn-lg"><?= $ev ? 'Salvar alterações' : 'Criar evento' ?></button>
    </form>
</section>
<script>
(function () {
    var city = document.getElementById('city_id'), region = document.getElementById('region_id');
    function sync() {
        Array.prototype.forEach.call(region.options, function (o) {
            if (!o.dataset.city) return;
            o.hidden = o.dataset.city !== city.value;
            if (o.hidden && o.selected) region.value = '';
        });
    }
    city.addEventListener('change', sync); sync();
})();
</script>
