<?php
declare(strict_types=1);

const ROLE_LABELS = [
    'admin' => 'Administrador',
    'producer' => 'Produtor',
    'staff' => 'Equipe de portaria',
    'participant' => 'Participante',
];

function user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['uid'] ?? null;
    $cache = $id ? one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]) : null;
    if ($id && !$cache) {
        unset($_SESSION['uid']);
    }
    return $cache;
}

function uid(): ?int
{
    return user()['id'] ?? null;
}

function has_role(string ...$roles): bool
{
    $u = user();
    return $u && in_array($u['role'], $roles, true);
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/entrar');
    }
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        abort(403, 'Esta área não está disponível para o seu perfil.');
    }
    return $u;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function too_many_attempts(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $n = (int) scalar('SELECT COUNT(*) FROM login_attempts WHERE (ip = ? OR email = ?) AND created_at > ?', [client_ip(), $email, $since]);
    return $n >= 8;
}

function record_attempt(string $email): void
{
    insert('login_attempts', ['ip' => client_ip(), 'email' => $email, 'created_at' => now()]);
}

/** O produtor dono do contexto: o próprio produtor ou o produtor da equipe. */
function producer_scope_id(array $u): ?int
{
    return match ($u['role']) {
        'producer' => (int) $u['id'],
        'staff' => $u['producer_id'] ? (int) $u['producer_id'] : null,
        default => null,
    };
}

function load_event_for_manager(int $eventId): array
{
    $u = require_role('producer', 'admin');
    $ev = one('SELECT * FROM events WHERE id = ?', [$eventId]);
    if (!$ev) {
        abort(404);
    }
    if ($u['role'] !== 'admin' && (int) $ev['producer_id'] !== (int) $u['id']) {
        abort(403);
    }
    return $ev;
}

function can_checkin_event(array $u, array $ev): bool
{
    if ($u['role'] === 'admin') {
        return true;
    }
    return producer_scope_id($u) === (int) $ev['producer_id'];
}

/* ---------- área +18 ---------- */

const ADULT_IDLE_SECONDS = 30 * 60;

/** A pessoa tem a área +18 liberada na conta e digitou o PIN nesta sessão. */
function adult_unlocked(): bool
{
    $u = user();
    if (!$u || !$u['adult_access']) {
        return in_array($u['role'] ?? '', ['admin'], true);
    }
    $until = $_SESSION['adult_until'] ?? 0;
    if ($until < time()) {
        unset($_SESSION['adult_until']);
        return false;
    }
    $_SESSION['adult_until'] = time() + ADULT_IDLE_SECONDS;
    return true;
}

function unlock_adult(): void
{
    $_SESSION['adult_until'] = time() + ADULT_IDLE_SECONDS;
}

function lock_adult(): void
{
    unset($_SESSION['adult_until']);
}

/** Exige área +18 desbloqueada; senão manda para a porta da área. */
function require_adult(): array
{
    $u = require_login();
    if (!adult_unlocked()) {
        $_SESSION['adult_intended'] = $_SERVER['REQUEST_URI'] ?? '/privado';
        redirect('/privado');
    }
    return $u;
}

/** Produtor/admin dono pode ver o próprio evento +18 sem PIN. */
function can_see_event(array $ev, ?array $u): bool
{
    $owner = $u && ((int) $ev['producer_id'] === (int) $u['id'] || $u['role'] === 'admin');
    if ($ev['status'] !== 'published' && !$owner) {
        return false;
    }
    if ($ev['adult'] && !$owner && !adult_unlocked()) {
        return false;
    }
    return true;
}
