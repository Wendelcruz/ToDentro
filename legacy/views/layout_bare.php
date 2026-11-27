<!doctype html>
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
<body class="<?= e($bodyClass ?? 'auth-page') ?>">
<?php foreach (take_flash() as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?> flash-floating"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
<?= $content ?>
</body>
</html>
