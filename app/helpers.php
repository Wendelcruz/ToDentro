<?php
declare(strict_types=1);

const TICKET_KINDS = [
    'casal' => ['label' => 'Casal', 'color' => '#8B5CF6', 'people' => 2],
    'solteiro' => ['label' => 'Solteiro', 'color' => '#3B82F6', 'people' => 1],
    'solteira' => ['label' => 'Solteira', 'color' => '#EC4899', 'people' => 1],
];

/** Paleta para os ingressos livres da área geral */
const GENERAL_COLORS = [
    '#F5C451' => 'Dourado',
    '#10B981' => 'Verde',
    '#06B6D4' => 'Turquesa',
    '#F97316' => 'Laranja',
    '#EF4444' => 'Vermelho',
    '#A3A3A3' => 'Prata',
];

const AGE_RATINGS = [0 => 'Livre', 10 => '10+', 12 => '12+', 14 => '14+', 16 => '16+', 18 => '18+'];

function age_badge(array $ev): string
{
    if (!empty($ev['adult'])) {
        return '<span class="age age-18">18+</span>';
    }
    $a = (int) ($ev['min_age'] ?? 0);
    return '<span class="age age-' . $a . '">' . e(AGE_RATINGS[$a] ?? 'Livre') . '</span>';
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(config('app_url'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . $path) . '?v=' . $v;
}

function upload_url(?string $path): ?string
{
    return $path ? url('uploads/' . $path) : null;
}

function money(int $cents): string
{
    return 'R$ ' . number_format($cents / 100, 2, ',', '.');
}

function parse_money(string $v): int
{
    $v = trim(str_replace(['R$', ' '], '', $v));
    if (str_contains($v, ',')) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    }
    return (int) round(((float) $v) * 100);
}

function kind_label(string $kind): string
{
    return TICKET_KINDS[$kind]['label'] ?? $kind;
}

function kind_color(string $kind): string
{
    return TICKET_KINDS[$kind]['color'] ?? '#999';
}

function kind_badge(string $kind): string
{
    return sprintf('<span class="kind kind-%s">%s</span>', e($kind), e(kind_label($kind)));
}

/** Nome exibido de um tipo de ingresso (linha de ticket_types). */
function type_label(array $type): string
{
    return $type['kind'] === 'geral' ? $type['name'] : kind_label($type['kind']);
}

function type_color(array $type): string
{
    return $type['kind'] === 'geral' ? ($type['color'] ?: '#F5C451') : kind_color($type['kind']);
}

/** Selo colorido: funciona para Casal/Solteiro/Solteira e para ingressos livres. */
function ticket_badge(string $label, string $color): string
{
    $ink = text_on($color);
    return sprintf('<span class="kind" style="background:%s;color:%s">%s</span>', e($color), $ink, e($label));
}

function type_badge(array $type): string
{
    return ticket_badge(type_label($type), type_color($type));
}

/** Cor de texto legível sobre um fundo. */
function text_on(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) {
        return '#fff';
    }
    [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160 ? '#15121b' : '#fff';
}

const PT_MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
const PT_WEEKDAYS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

function fmt_date(?string $dt, bool $withTime = true): string
{
    if (!$dt) {
        return '';
    }
    $t = strtotime($dt);
    $s = PT_WEEKDAYS[(int) date('w', $t)] . ', ' . date('d', $t) . ' ' . PT_MONTHS[(int) date('n', $t) - 1];
    if (date('Y', $t) !== date('Y')) {
        $s .= ' ' . date('Y', $t);
    }
    return $withTime ? $s . ' · ' . date('H\hi', $t) : $s;
}

function fmt_datetime_short(?string $dt): string
{
    return $dt ? date('d/m/Y H:i', strtotime($dt)) : '';
}

function fmt_cpf(?string $cpf): string
{
    if (!$cpf || strlen($cpf) !== 11) {
        return (string) $cpf;
    }
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9);
}

function mask_cpf(?string $cpf): string
{
    if (!$cpf || strlen($cpf) !== 11) {
        return '';
    }
    return '***.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-**';
}

function only_digits(?string $v): string
{
    return preg_replace('/\D+/', '', (string) $v);
}

function valid_cpf(string $cpf): bool
{
    $cpf = only_digits($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $sum = 0;
        for ($i = 0; $i < $t; $i++) {
            $sum += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $d = ((10 * $sum) % 11) % 10;
        if ((int) $cpf[$t] !== $d) {
            return false;
        }
    }
    return true;
}

function age_from(string $birthDate): int
{
    $b = new DateTime($birthDate);
    return (int) $b->diff(new DateTime('today'))->y;
}

function random_code(int $len = 10): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < $len; $i++) {
        $s .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $s;
}

function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text));
    return trim($text, '-') ?: 'evento';
}

/* ---------- requisição / resposta ---------- */

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && str_starts_with($ref, rtrim(config('app_url'), '/'))) {
        header('Location: ' . $ref);
        exit;
    }
    redirect('/');
}

function json_out($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Acesso negado', 404 => 'Página não encontrada', 419 => 'Sessão expirada', 500 => 'Erro interno'];
    view('error', ['code' => $code, 'title' => $titles[$code] ?? 'Erro', 'message' => $message]);
    exit;
}

/* ---------- views ---------- */

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require ROOT . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require ROOT . '/views/' . $name . '.php';
}

/* ---------- flash / old input ---------- */

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function keep_old(): void
{
    $data = $_POST;
    unset($data['password'], $data['password2'], $data['_csrf']);
    $_SESSION['old'] = $data;
}

function old(string $key, $default = '')
{
    return $_SESSION['old_view'][$key] ?? $default;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(419, 'Sua sessão expirou. Volte e tente de novo.');
    }
}

/* ---------- uploads ---------- */

/**
 * Salva uma imagem enviada, regravando-a com GD (remove metadados/EXIF e
 * qualquer conteúdo escondido). Retorna o caminho relativo em /uploads.
 */
function save_image(array $file, string $folder, int $maxW = 1600): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException('Imagem muito grande (máximo 8 MB).');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Envie uma imagem JPG, PNG ou WEBP.');
    }
    $src = @$types[$info[2]]($file['tmp_name']);
    if (!$src) {
        throw new RuntimeException('Não foi possível ler a imagem.');
    }
    [$w, $h] = [$info[0], $info[1]];
    $scale = min(1, $maxW / $w);
    $nw = (int) round($w * $scale);
    $nh = (int) round($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $dir = ROOT . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = $folder . '/' . bin2hex(random_bytes(12)) . '.jpg';
    imagejpeg($dst, ROOT . '/uploads/' . $name, 85);
    imagedestroy($src);
    imagedestroy($dst);
    return $name;
}

function send_mail(string $to, string $subject, string $body): void
{
    $headers = [
        'From: ' . config('app_name') . ' <' . config('mail_from') . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    if (config('debug')) {
        file_put_contents(ROOT . '/storage/logs/mail.log', "[" . now() . "] $to | $subject\n$body\n\n", FILE_APPEND);
        return;
    }
    @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
