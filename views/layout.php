<?php
$u = user();
$nav = [];
if ($u) {
    $nav = match ($u['role']) {
        'admin' => [['/admin', 'Painel'], ['/', 'Eventos'], ['/admin/usuarios', 'Usuários'], ['/admin/cidades', 'Cidades'], ['/admin/repasses', 'Repasses'], ['/produtor/convites', 'Convites +18'], ['/portaria', 'Portaria'], ['/suporte', 'Suporte']],
        'producer' => [['/produtor', 'Meus eventos'], ['/produtor/eventos/novo', 'Novo evento'], ['/produtor/convites', 'Convites +18'], ['/produtor/equipe', 'Equipe'], ['/produtor/financeiro', 'Financeiro'], ['/portaria', 'Portaria'], ['/', 'Explorar'], ['/suporte', 'Suporte']],
        'staff' => [['/portaria', 'Portaria']],
        default => array_merge(
            [['/', 'Eventos']],
            $u['adult_access'] ? [['/privado', 'Privê +18']] : [],
            [['/meus-ingressos', 'Meus ingressos'], ['/suporte', 'Suporte']]
        ),
    };
}
$adultMode = !empty($adultArea);
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0e0c12">
<title><?= isset($title) ? e($title) . ' · ' : '' ?><?= e(config('app_name')) ?></title>
<link rel="icon" href="<?= asset('img/icon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="<?= $adultMode ? 'adult-mode' : '' ?>">
<header class="topbar">
    <a class="brand" href="<?= url($adultMode ? '/privado' : '/') ?>">Tô <span>Dentro</span><?php if ($adultMode): ?> <em class="prive">Privê +18</em><?php endif; ?></a>
    <?php if ($u && $adultMode && adult_unlocked()): ?>
        <form method="post" action="<?= url('/privado/bloquear') ?>" class="lock-form"><?= csrf_field() ?><button class="btn btn-sm">Sair da área +18</button></form>
    <?php endif; ?>
    <?php if (!$u): ?>
    <nav class="guest-nav">
        <a class="btn btn-sm" href="<?= url('/entrar') ?>">Entrar</a>
        <a class="btn btn-sm btn-primary" href="<?= url('/cadastro') ?>">Criar conta</a>
    </nav>
    <?php else: ?>
    <nav class="nav-desktop">
        <?php foreach ($nav as [$href, $label]): ?>
            <a href="<?= url($href) ?>" class="<?= $current === $href ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <details class="menu">
        <summary aria-label="Menu"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span></summary>
        <div class="menu-panel">
            <div class="menu-head"><strong><?= e($u['name']) ?></strong><small><?= e(ROLE_LABELS[$u['role']] ?? '') ?></small></div>
            <div class="menu-mobile">
            <?php foreach ($nav as [$href, $label]): ?>
                <a href="<?= url($href) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            </div>
            <?php if ($u['role'] !== 'staff'): ?><a href="<?= url('/conta') ?>">Minha conta</a><?php endif; ?>
            <form method="post" action="<?= url('/sair') ?>"><?= csrf_field() ?><button class="linklike">Sair</button></form>
        </div>
    </details>
    <?php endif; ?>
</header>
<main class="container">
    <?php foreach (take_flash() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="footer">
    <span><?= e(config('app_name')) ?> · eventos em Belo Horizonte</span>
    <span><a href="<?= url('/termos') ?>">Termos</a> · <a href="<?= url('/privacidade') ?>">Privacidade</a></span>
</footer>
</body>
</html>
