<?php
declare(strict_types=1);

route('GET', '/admin', function () {
    require_role('admin');
    $stats = [
        'members' => (int) scalar("SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'participant'"),
        'producers' => (int) scalar("SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'producer'"),
        'requests' => (int) scalar("SELECT COUNT(*) FROM users WHERE producer_request = 1 AND role = 'participant' AND status = 'active'"),
        'events' => (int) scalar("SELECT COUNT(*) FROM events WHERE status = 'published' AND ends_at > ?", [now()]),
        'gross' => (int) scalar("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE status = 'paid'"),
        'fees' => (int) scalar("SELECT COALESCE(SUM(fee_cents),0) FROM orders WHERE status = 'paid'"),
        'payouts' => (int) scalar("SELECT COUNT(*) FROM payouts WHERE status = 'requested'"),
        'support' => (int) scalar("SELECT COUNT(*) FROM support_threads WHERE status = 'open'"),
    ];
    $events = all(
        "SELECT e.*, u.name AS producer_name, c.name AS city_name FROM events e
           JOIN users u ON u.id = e.producer_id JOIN cities c ON c.id = e.city_id
          ORDER BY e.starts_at DESC LIMIT 50"
    );
    view('admin/dashboard', ['stats' => $stats, 'events' => $events]);
});

route('GET', '/admin/usuarios', function () {
    require_role('admin');
    $q = trim((string) input('q'));
    $filter = input('filtro');
    $sql = "SELECT u.*, i.name AS inviter FROM users u LEFT JOIN users i ON i.id = u.invited_by WHERE u.status <> 'deleted'";
    $p = [];
    if ($q !== '') {
        $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.cpf LIKE ?)';
        array_push($p, "%$q%", "%$q%", only_digits($q) ? only_digits($q) . '%' : '-');
    }
    if ($filter === 'pedidos') {
        $sql .= " AND u.producer_request = 1 AND u.role = 'participant'";
    } elseif (isset(ROLE_LABELS[$filter])) {
        $sql .= ' AND u.role = ?';
        $p[] = $filter;
    }
    $sql .= ' ORDER BY u.producer_request DESC, u.id DESC LIMIT 200';
    view('admin/users', ['users' => all($sql, $p), 'q' => $q, 'filter' => $filter]);
});

route('POST', '/admin/usuarios/{id}', function ($id) {
    $me = require_role('admin');
    $u = one('SELECT * FROM users WHERE id = ?', [(int) $id]);
    if (!$u || (int) $u['id'] === (int) $me['id']) {
        flash('error', 'Não é possível alterar este usuário.');
        redirect('/admin/usuarios');
    }
    $data = [];
    $role = input('role');
    if (isset(ROLE_LABELS[$role]) && $role !== 'staff') {
        $data['role'] = $role;
        if ($role === 'producer') {
            $data['producer_request'] = 0;
        }
    }
    if (input('reject_request')) {
        $data['producer_request'] = 0;
    }
    $status = input('status');
    if (in_array($status, ['active', 'blocked'], true)) {
        $data['status'] = $status;
    }
    if (array_key_exists('asaas_wallet_id', $_POST)) {
        $data['asaas_wallet_id'] = mb_substr(input('asaas_wallet_id'), 0, 80) ?: null;
    }
    if ($data) {
        update('users', $data, 'id = :id', ['id' => $u['id']]);
        flash('success', 'Usuário atualizado.');
    }
    back();
});

route('GET', '/admin/cidades', function () {
    require_role('admin');
    $cities = all('SELECT * FROM cities ORDER BY active DESC, name');
    foreach ($cities as &$c) {
        $c['regions'] = all('SELECT * FROM regions WHERE city_id = ? ORDER BY sort', [$c['id']]);
    }
    unset($c);
    view('admin/cities', ['cities' => $cities]);
});

route('POST', '/admin/cidades', function () {
    require_role('admin');
    if ($cid = (int) input('toggle')) {
        q('UPDATE cities SET active = 1 - active WHERE id = ?', [$cid]);
    } elseif ($cid = (int) input('city_id')) {
        $name = mb_substr(input('region'), 0, 120);
        if ($name !== '') {
            insert('regions', ['city_id' => $cid, 'name' => $name, 'sort' => (int) scalar('SELECT COUNT(*) FROM regions WHERE city_id = ?', [$cid])]);
        }
    } elseif ($rid = (int) input('remove_region')) {
        if (!scalar('SELECT COUNT(*) FROM events WHERE region_id = ?', [$rid])) {
            q('DELETE FROM regions WHERE id = ?', [$rid]);
        } else {
            flash('error', 'Há eventos nesta região; ela não pode ser removida.');
        }
    } else {
        $name = mb_substr(input('name'), 0, 120);
        $uf = strtoupper(substr(input('state'), 0, 2));
        if ($name !== '' && strlen($uf) === 2) {
            insert('cities', ['name' => $name, 'state' => $uf, 'active' => 0]);
            flash('success', "$name adicionada (desativada). Ative quando for lançar lá.");
        }
    }
    redirect('/admin/cidades');
});

route('GET', '/admin/repasses', function () {
    require_role('admin');
    $rows = all(
        "SELECT p.*, e.title, e.ends_at, u.name AS producer_name, u.email
           FROM payouts p JOIN events e ON e.id = p.event_id JOIN users u ON u.id = p.producer_id
          ORDER BY p.status = 'requested' DESC, p.id DESC LIMIT 200"
    );
    view('admin/payouts', ['payouts' => $rows]);
});

route('POST', '/admin/repasses/{id}', function ($id) {
    require_role('admin');
    $p = one("SELECT * FROM payouts WHERE id = ? AND status = 'requested'", [(int) $id]);
    if ($p) {
        if (input('action') === 'paid') {
            update('payouts', ['status' => 'paid', 'paid_at' => now(), 'note' => mb_substr(input('note'), 0, 255) ?: null], 'id = :id', ['id' => $p['id']]);
            flash('success', 'Repasse marcado como pago.');
        } elseif (input('action') === 'reject') {
            update('payouts', ['status' => 'rejected', 'note' => mb_substr(input('note'), 0, 255) ?: null], 'id = :id', ['id' => $p['id']]);
            flash('success', 'Repasse recusado. O saldo volta a ficar disponível.');
        }
    }
    redirect('/admin/repasses');
});
