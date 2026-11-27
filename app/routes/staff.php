<?php
declare(strict_types=1);

route('GET', '/portaria', function () {
    $u = require_role('staff', 'producer', 'admin');
    $since = date('Y-m-d H:i:s', time() - 86400);
    if ($u['role'] === 'admin') {
        $events = all("SELECT * FROM events WHERE status = 'published' AND ends_at > ? ORDER BY starts_at", [$since]);
    } else {
        $events = all("SELECT * FROM events WHERE producer_id = ? AND status = 'published' AND ends_at > ? ORDER BY starts_at", [producer_scope_id($u), $since]);
    }
    view('staff/index', ['events' => $events]);
});

function load_checkin_event(int $id): array
{
    $u = require_role('staff', 'producer', 'admin');
    $ev = one('SELECT * FROM events WHERE id = ?', [$id]);
    if (!$ev || !can_checkin_event($u, $ev)) {
        abort(404);
    }
    return $ev;
}

function checkin_stats(int $eventId): array
{
    $r = one(
        "SELECT COUNT(*) AS total, SUM(CASE WHEN t.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS inside
           FROM tickets t JOIN orders o ON o.id = t.order_id
          WHERE t.event_id = ? AND o.status = 'paid' AND t.status = 'valid'",
        [$eventId]
    );
    return ['total' => (int) $r['total'], 'inside' => (int) $r['inside']];
}

route('GET', '/portaria/{id}', function ($id) {
    $ev = load_checkin_event((int) $id);
    view('staff/scanner', ['ev' => $ev, 'stats' => checkin_stats((int) $ev['id'])], 'layout_bare');
});

route('POST', '/portaria/{id}/checkin', function ($id) {
    $u = user();
    $ev = load_checkin_event((int) $id);
    $code = strtoupper(trim((string) input('code')));
    if (preg_match('#/ingresso/([A-Z0-9]+)#i', $code, $m)) {
        $code = strtoupper($m[1]);
    }
    $t = one(
        'SELECT t.*, o.status AS order_status FROM tickets t JOIN orders o ON o.id = t.order_id WHERE t.code = ?',
        [$code]
    );
    $base = fn(string $result, string $msg, ?array $t = null) => json_out([
        'result' => $result,
        'message' => $msg,
        'ticket' => $t ? [
            'name' => $t['holder_name'],
            'cpf' => mask_cpf($t['holder_cpf']),
            'kind' => $t['kind'],
            'kind_label' => $t['label'],
            'color' => $t['color'],
            'checked_in_at' => $t['checked_in_at'] ? date('H:i', strtotime($t['checked_in_at'])) : null,
        ] : null,
        'stats' => checkin_stats((int) $ev['id']),
    ]);

    if (!$t) {
        $base('error', 'Ingresso não encontrado.');
    }
    if ((int) $t['event_id'] !== (int) $ev['id']) {
        $base('error', 'Este ingresso é de outro evento.', $t);
    }
    if ($t['order_status'] !== 'paid' || $t['status'] !== 'valid') {
        $base('error', 'Ingresso cancelado ou não pago.', $t);
    }
    if ($t['checked_in_at']) {
        $base('warning', 'Este ingresso JÁ ENTROU às ' . date('H:i', strtotime($t['checked_in_at'])) . '.', $t);
    }
    $n = q('UPDATE tickets SET checked_in_at = ?, checked_in_by = ? WHERE id = ? AND checked_in_at IS NULL', [now(), $u['id'], $t['id']])->rowCount();
    if ($n !== 1) {
        $base('warning', 'Este ingresso acabou de ser lido em outro aparelho.', $t);
    }
    $t['checked_in_at'] = null;
    $base('ok', 'Entrada liberada', $t);
});

route('GET', '/portaria/{id}/buscar', function ($id) {
    $ev = load_checkin_event((int) $id);
    $term = trim((string) input('q'));
    if (mb_strlen($term) < 3) {
        json_out(['results' => []]);
    }
    $digits = only_digits($term);
    $like = '%' . $term . '%';
    $rows = all(
        "SELECT t.code, t.holder_name, t.holder_cpf, t.label, t.color, t.checked_in_at
           FROM tickets t JOIN orders o ON o.id = t.order_id
          WHERE t.event_id = ? AND o.status = 'paid' AND t.status = 'valid'
            AND (t.holder_name LIKE ? OR (? <> '' AND t.holder_cpf LIKE ?))
          ORDER BY t.holder_name LIMIT 20",
        [$ev['id'], $like, $digits, $digits . '%']
    );
    json_out(['results' => array_map(fn($r) => [
        'code' => $r['code'],
        'name' => $r['holder_name'],
        'cpf' => mask_cpf($r['holder_cpf']),
        'kind_label' => $r['label'],
        'color' => $r['color'],
        'inside' => (bool) $r['checked_in_at'],
    ], $rows)]);
});
