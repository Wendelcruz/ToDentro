<?php
$title = $adultArea ? 'Privê +18' : 'Eventos';
$basePath = $adultArea ? '/privado' : '/';
$cityName = '';
foreach ($cities as $c) {
    if ((int) $c['id'] === $cityId) {
        $cityName = $c['name'];
    }
}
$q = fn(array $over) => url($basePath . '?' . http_build_query(array_filter(array_merge(['cidade' => $cityId, 'regiao' => $regionId ?: null, 'quando' => $when ?: null], $over))));
?>
<?php if (!user()): ?>
<section class="hero-guest">
    <div class="landing-glow" aria-hidden="true"></div>
    <h1>Os melhores eventos de <span>Belo Horizonte</span></h1>
    <p>Shows, festas, teatro e experiências. Compre com Pix ou cartão e entre com QR Code.</p>
    <div class="actions"><a class="btn btn-primary" href="<?= url('/cadastro') ?>">Criar conta grátis</a><a class="btn" href="<?= url('/entrar') ?>">Entrar</a></div>
</section>
<?php endif; ?>
<?php if ($adultArea): ?>
<div class="adult-banner">Você está na área exclusiva +18. Nada daqui aparece na área geral, e ela se fecha sozinha após 30 minutos sem uso.</div>
<?php endif; ?>
<section class="page-head">
    <div>
        <p class="eyebrow"><?= $adultArea ? 'Privê · acontecendo em' : 'Acontecendo em' ?></p>
        <h1 class="city-title"><?= e($cityName ?: 'sua cidade') ?></h1>
    </div>
    <?php if (count($cities) > 1): ?>
    <form method="get" class="city-switch" action="<?= url($basePath) ?>">
        <select name="cidade" onchange="this.form.submit()" aria-label="Cidade">
            <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $c['id'] === $cityId ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</section>

<nav class="chips" aria-label="Quando">
    <a class="chip <?= !$when ? 'on' : '' ?>" href="<?= $q(['quando' => null]) ?>">Todos</a>
    <a class="chip <?= $when === 'fds' ? 'on' : '' ?>" href="<?= $q(['quando' => 'fds']) ?>">Fim de semana</a>
    <a class="chip <?= $when === 'semana' ? 'on' : '' ?>" href="<?= $q(['quando' => 'semana']) ?>">Próximos 7 dias</a>
</nav>
<nav class="chips chips-scroll" aria-label="Região">
    <a class="chip <?= !$regionId ? 'on' : '' ?>" href="<?= $q(['regiao' => null]) ?>">Todas as regiões</a>
    <?php foreach ($regions as $r): ?>
        <a class="chip <?= $regionId === (int) $r['id'] ? 'on' : '' ?>" href="<?= $q(['regiao' => $r['id']]) ?>"><?= e(preg_replace('/\s*\(.*\)$/', '', $r['name'])) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$events): ?>
    <section class="empty">
        <h2>Nenhum evento por aqui ainda</h2>
        <p class="muted">Tente outra região ou volte em breve. Novos eventos aparecem toda semana.</p>
    </section>
<?php else: ?>
    <section class="event-grid">
        <?php foreach ($events as $ev) partial('partials/event_card', ['ev' => $ev]); ?>
    </section>
<?php endif; ?>
