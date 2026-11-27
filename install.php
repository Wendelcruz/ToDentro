<?php
declare(strict_types=1);

/**
 * Instalador do Tô Dentro.
 * Rode uma única vez pelo navegador (https://seudominio/install.php).
 * Depois de instalar, este arquivo se bloqueia sozinho; apague-o do servidor por segurança.
 */

define('INSTALL_LOCK', __DIR__ . '/storage/installed.lock');

if (is_file(INSTALL_LOCK)) {
    http_response_code(403);
    exit('Instalação já concluída. Apague o arquivo install.php do servidor.');
}

foreach (['storage', 'storage/logs', 'uploads'] as $d) {
    if (!is_dir(__DIR__ . "/$d")) {
        @mkdir(__DIR__ . "/$d", 0755, true);
    }
}

function render_config(array $v): string
{
    $tpl = file_get_contents(__DIR__ . '/config.example.php');
    $map = [
        "'app_url' => 'http://localhost:8080'" => "'app_url' => " . var_export(rtrim($v['app_url'], '/'), true),
        "'driver' => 'mysql',            // 'mysql' na Hostinger, 'sqlite' para teste local" => "'driver' => " . var_export($v['driver'], true) . ',',
        "'host' => 'localhost'" => "'host' => " . var_export($v['host'], true),
        "'name' => 'u000000000_todentro'" => "'name' => " . var_export($v['name'], true),
        "'user' => 'u000000000_admin'" => "'user' => " . var_export($v['user'], true),
        "'pass' => 'TROQUE_ESTA_SENHA'" => "'pass' => " . var_export($v['pass'], true),
        "'debug' => false" => "'debug' => " . ($v['debug'] ? 'true' : 'false'),
    ];
    return strtr($tpl, $map);
}

function run_install(array $v): void
{
    if (!filter_var($v['admin_email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail do administrador inválido.');
    }
    if (strlen($v['admin_pass']) < 10) {
        throw new RuntimeException('A senha do administrador precisa ter pelo menos 10 caracteres.');
    }
    file_put_contents(__DIR__ . '/config.php', render_config($v));
    require_once __DIR__ . '/app/bootstrap.php';
    require_once __DIR__ . '/app/schema.php';
    schema_install();
    if (!scalar("SELECT COUNT(*) FROM users WHERE role = 'admin'")) {
        insert('users', [
            'role' => 'admin',
            'name' => $v['admin_name'],
            'email' => strtolower($v['admin_email']),
            'password_hash' => password_hash($v['admin_pass'], PASSWORD_DEFAULT),
            'city_id' => 1,
            'status' => 'active',
            'terms_accepted_at' => now(),
            'created_at' => now(),
        ]);
    }
    file_put_contents(INSTALL_LOCK, date('c'));
}

/* ---------- linha de comando (teste local) ---------- */
if (PHP_SAPI === 'cli') {
    $o = getopt('', ['url:', 'sqlite', 'email:', 'pass:', 'name:', 'debug']);
    run_install([
        'app_url' => $o['url'] ?? 'http://localhost:8080',
        'driver' => isset($o['sqlite']) ? 'sqlite' : 'mysql',
        'host' => 'localhost', 'name' => '', 'user' => '', 'pass' => '',
        'admin_name' => $o['name'] ?? 'Administrador',
        'admin_email' => $o['email'] ?? 'admin@todentro.local',
        'admin_pass' => $o['pass'] ?? 'troque-esta-senha',
        'debug' => isset($o['debug']),
    ]);
    echo "Instalado.\n";
    exit;
}

/* ---------- navegador ---------- */
$error = null;
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$guessUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$v = [
    'app_url' => $_POST['app_url'] ?? $guessUrl,
    'driver' => 'mysql',
    'host' => $_POST['host'] ?? 'localhost',
    'name' => $_POST['name'] ?? '',
    'user' => $_POST['user'] ?? '',
    'pass' => $_POST['pass'] ?? '',
    'admin_name' => trim($_POST['admin_name'] ?? ''),
    'admin_email' => trim($_POST['admin_email'] ?? ''),
    'admin_pass' => $_POST['admin_pass'] ?? '',
    'debug' => false,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $v['host'], $v['name']), $v['user'], $v['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        run_install($v);
        header('Location: ' . rtrim($v['app_url'], '/') . '/entrar?instalado=1');
        exit;
    } catch (Throwable $e) {
        @unlink(__DIR__ . '/config.php');
        $error = $e instanceof PDOException ? 'Não consegui conectar ao banco: ' . $e->getMessage() : $e->getMessage();
    }
}
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalar Tô Dentro</title>
<link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-page">
<main class="auth-card wide">
    <div class="brand-lg">Tô <span>Dentro</span></div>
    <h1>Instalação</h1>
    <p class="muted">Crie o banco MySQL no hPanel da Hostinger (Bancos de dados → MySQL) e preencha os dados abaixo.</p>
    <?php if ($error): ?><div class="flash flash-error"><?= $h($error) ?></div><?php endif; ?>
    <form method="post" class="form">
        <label>Endereço do site<input name="app_url" value="<?= $h($v['app_url']) ?>" required></label>
        <fieldset>
            <legend>Banco de dados MySQL</legend>
            <label>Servidor<input name="host" value="<?= $h($v['host']) ?>" required></label>
            <label>Nome do banco<input name="name" value="<?= $h($v['name']) ?>" required></label>
            <label>Usuário<input name="user" value="<?= $h($v['user']) ?>" required></label>
            <label>Senha<input name="pass" type="password" value="" required></label>
        </fieldset>
        <fieldset>
            <legend>Seu acesso de administrador</legend>
            <label>Nome<input name="admin_name" value="<?= $h($v['admin_name']) ?>" required></label>
            <label>E-mail<input name="admin_email" type="email" value="<?= $h($v['admin_email']) ?>" required></label>
            <label>Senha (mínimo 10 caracteres)<input name="admin_pass" type="password" minlength="10" required></label>
        </fieldset>
        <button class="btn btn-primary btn-block">Instalar</button>
    </form>
</main>
</body>
</html>
