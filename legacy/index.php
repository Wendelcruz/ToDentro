<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$GLOBALS['ROUTES'] = [];

function route(string $methods, string $pattern, callable $handler): void
{
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
    foreach (explode('|', $methods) as $m) {
        $GLOBALS['ROUTES'][] = [$m, $regex, $handler];
    }
}

require __DIR__ . '/app/routes/public.php';
require __DIR__ . '/app/routes/adult.php';
require __DIR__ . '/app/routes/participant.php';
require __DIR__ . '/app/routes/producer.php';
require __DIR__ . '/app/routes/staff.php';
require __DIR__ . '/app/routes/admin.php';

// "old input" vale só para a próxima página
$_SESSION['old_view'] = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = rtrim(parse_url(config('app_url'), PHP_URL_PATH) ?? '', '/');
if ($base && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    foreach ($GLOBALS['ROUTES'] as [$m, $regex, $handler]) {
        if ($m === $method && preg_match($regex, $path, $mm)) {
            if ($method === 'POST' && !str_starts_with($path, '/webhook/')) {
                csrf_check();
            }
            $params = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler(...array_values($params));
            exit;
        }
    }
    abort(404);
} catch (Throwable $e) {
    error_log((string) $e);
    if (config('debug')) {
        http_response_code(500);
        echo '<pre>' . e((string) $e) . '</pre>';
        exit;
    }
    abort(500, 'Algo deu errado. Tente novamente em instantes.');
}
