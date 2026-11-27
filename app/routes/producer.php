<?php
declare(strict_types=1);

route('GET', '/produtor', function () {
    $u = require_role('producer', 'admin');
    $events = all(
        "SELECT e.*, c.name AS city_name,
            (SELECT COUNT(*) FROM tickets t JOIN orders o ON o.id = t.order_id WHERE t.event_id = e.id AND o.status = 'paid') AS tickets_sold,
            (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id AND t.checked_in_at IS NOT NULL) AS checked_in
           FROM events e JOIN cities c ON c.id = e.city_id
          WHERE e.producer_id = ? ORDER BY e.starts_at DESC",
        [$u['id']]
    );
    $totals = ['gross' => 0, 'producer' => 0, 'available' => 0];
    foreach ($events as &$ev) {
        $ev['cash'] = event_cash($ev);
        $totals['gross'] += $ev['cash']['gross'];
        $totals['producer'] += $ev['cash']['producer'];
        if ($ev['cash']['released']) {
            $totals['available'] += $ev['cash']['available'];
        }
    }
    unset($ev);
    view('producer/dashboard', ['events' => $events, 'totals' => $totals, 'u' => $u]);
});

/* ---------- criar / editar evento ---------- */

function event_form_data(): array
{
    return [
        'cities' => all('SELECT * FROM cities WHERE active = 1 ORDER BY name'),
        'regions' => all('SELECT * FROM regions ORDER BY city_id, sort'),
    ];
}

function event_from_input(array $current = []): array
{
    $title = mb_substr(input('title'), 0, 160);
    $starts = str_replace('T', ' ', input('starts_at'));
    $ends = str_replace('T', ' ', input('ends_at'));
    $cityId = (int) input('city_id');
    $errors = [];
    if (mb_strlen($title) < 3) {
        $errors[] = 'Dê um nome ao evento.';
    }
    if (!strtotime($starts) || !strtotime($ends) || strtotime($ends) <= strtotime($starts)) {
        $errors[] = 'Confira a data e o horário de início e de término.';
    }
    if (!scalar('SELECT COUNT(*) FROM cities WHERE id = ? AND active = 1', [$cityId])) {
        $errors[] = 'Escolha uma cidade liberada.';
    }
    if (mb_strlen(input('address')) < 5) {
        $errors[] = 'Informe o endereço completo.';
    }
    $regionId = (int) input('region_id') ?: null;
    if ($regionId && !scalar('SELECT COUNT(*) FROM regions WHERE id = ? AND city_id = ?', [$regionId, $cityId])) {
        $regionId = null;
    }
    $links = array_values(array_filter(array_map('trim', explode("\n", (string) input('links'))), fn($l) => preg_match('#^https?://#i', $l)));
    if ($errors) {
        keep_old();
        flash('error', implode(' ', $errors));
        back();
    }
    return [
        'title' => $title,
        'slug' => slugify($title),
        'description' => mb_substr(input('description'), 0, 10000),
        'city_id' => $cityId,
        'region_id' => $regionId,
        'neighborhood' => mb_substr(input('neighborhood'), 0, 120),
        'address' => mb_substr(input('address'), 0, 255),
        'address_hidden' => input('address_hidden') ? 1 : 0,
        'links' => implode("\n", array_slice($links, 0, 5)),
        'starts_at' => date('Y-m-d H:i:s', strtotime($starts)),
        'ends_at' => date('Y-m-d H:i:s', strtotime($ends)),
        'fee_payer' => input('fee_payer') === 'producer' ? 'producer' : 'buyer',
        'min_age' => array_key_exists((int) input('min_age'), AGE_RATINGS) ? (int) input('min_age') : 0,
    ];
}

/** Define se o evento é da área +18. Só pode mudar enquanto não houver ingressos cadastrados. */
function event_adult_flag(?array $ev): array
{
    if ($ev && scalar('SELECT COUNT(*) FROM ticket_types WHERE event_id = ?', [$ev['id']])) {
        return [];
    }
    return ['adult' => input('adult') ? 1 : 0];
}

route('GET', '/produtor/eventos/novo', function () {
    require_role('producer', 'admin');
    view('producer/event_form', event_form_data() + ['ev' => null]);
});

route('POST', '/produtor/eventos/novo', function () {
    $u = require_role('producer', 'admin');
    $data = event_from_input();
    try {
        $data['cover'] = isset($_FILES['cover']) ? save_image($_FILES['cover'], 'covers') : null;
    } catch (RuntimeException $e) {
        keep_old();
        flash('error', $e->getMessage());
        back();
    }
    $id = insert('events', $data + event_adult_flag(null) + ['producer_id' => $u['id'], 'status' => 'draft', 'created_at' => now()]);
    flash('success', 'Evento criado como rascunho. Agora cadastre os ingressos e publique.');
    redirect('/produtor/eventos/' . $id);
});

route('GET', '/produtor/eventos/{id}/editar', function ($id) {
    $ev = load_event_for_manager((int) $id);
    view('producer/event_form', event_form_data() + ['ev' => $ev]);
});

route('POST', '/produtor/eventos/{id}/editar', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $data = event_from_input($ev);
    try {
        if (!empty($_FILES['cover']['name'])) {
            $data['cover'] = save_image($_FILES['cover'], 'covers');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        back();
    }
    update('events', $data + event_adult_flag($ev), 'id = :id', ['id' => $ev['id']]);
    if ((int) scalar("SELECT COUNT(*) FROM orders WHERE event_id = ? AND status = 'paid'", [$ev['id']])
        && ($ev['starts_at'] !== $data['starts_at'] || $ev['address'] !== $data['address'])) {
        insert('announcements', [
            'event_id' => $ev['id'],
            'body' => 'Atualização do evento: ' . fmt_date($data['starts_at']) . ' · ' . $data['address'],
            'created_at' => now(),
        ]);
    }
    flash('success', 'Evento atualizado.');
    redirect('/produtor/eventos/' . $ev['id']);
});

/* ---------- painel de um evento ---------- */

route('GET', '/produtor/eventos/{id}', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $types = all('SELECT * FROM ticket_types WHERE event_id = ? ORDER BY sort, id', [$ev['id']]);
    foreach ($types as &$t) {
        $t['sold'] = (int) scalar("SELECT COUNT(*) FROM orders WHERE ticket_type_id = ? AND status = 'paid'", [$t['id']]);
        $t['available'] = ticket_type_available($t);
    }
    unset($t);
    $byKind = all(
        "SELECT t.label, t.color, COUNT(*) AS n, SUM(CASE WHEN t.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS inside
           FROM tickets t JOIN orders o ON o.id = t.order_id
          WHERE t.event_id = ? AND o.status = 'paid' GROUP BY t.label, t.color ORDER BY n DESC",
        [$ev['id']]
    );
    $participants = all(
        "SELECT t.*, u.email, u.phone, o.id AS order_id, o.paid_at
           FROM tickets t JOIN orders o ON o.id = t.order_id JOIN users u ON u.id = o.user_id
          WHERE t.event_id = ? AND o.status = 'paid' ORDER BY t.holder_name",
        [$ev['id']]
    );
    $producer = one('SELECT * FROM users WHERE id = ?', [$ev['producer_id']]);
    view('producer/event_manage', [
        'ev' => $ev,
        'types' => $types,
        'byKind' => $byKind,
        'participants' => $participants,
        'cash' => event_cash($ev),
        'payouts' => all('SELECT * FROM payouts WHERE event_id = ? ORDER BY id DESC', [$ev['id']]),
        'photos' => all('SELECT * FROM event_photos WHERE event_id = ? ORDER BY id', [$ev['id']]),
        'announcements' => all('SELECT * FROM announcements WHERE event_id = ? ORDER BY id DESC', [$ev['id']]),
        'producer' => $producer,
        'tab' => input('aba', 'resumo'),
    ]);
});

route('POST', '/produtor/eventos/{id}/status', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $to = input('status');
    if ($to === 'published') {
        if (!scalar('SELECT COUNT(*) FROM ticket_types WHERE event_id = ? AND active = 1', [$ev['id']])) {
            flash('error', 'Cadastre pelo menos um tipo de ingresso antes de publicar.');
            redirect('/produtor/eventos/' . $ev['id'] . '?aba=ingressos');
        }
        update('events', ['status' => 'published'], 'id = :id', ['id' => $ev['id']]);
        flash('success', 'Evento publicado! Ele já aparece para os membros da cidade.');
    } elseif ($to === 'draft') {
        update('events', ['status' => 'draft'], 'id = :id', ['id' => $ev['id']]);
        flash('success', 'Evento ocultado. Ingressos já vendidos continuam válidos.');
    } elseif ($to === 'cancelled' && input('confirm') === 'CANCELAR') {
        update('events', ['status' => 'cancelled'], 'id = :id', ['id' => $ev['id']]);
        $fails = 0;
        foreach (all("SELECT * FROM orders WHERE event_id = ? AND status = 'paid'", [$ev['id']]) as $o) {
            try {
                refund_order($o);
            } catch (Throwable $e) {
                error_log((string) $e);
                $fails++;
            }
        }
        insert('announcements', ['event_id' => $ev['id'], 'body' => 'Este evento foi cancelado pelo produtor. Os valores pagos serão devolvidos integralmente.', 'created_at' => now()]);
        flash($fails ? 'error' : 'success', $fails ? "Evento cancelado, mas $fails estorno(s) falharam. Veja com o suporte." : 'Evento cancelado e todos os pedidos estornados.');
    } else {
        flash('error', 'Para cancelar, digite CANCELAR no campo de confirmação.');
    }
    redirect('/produtor/eventos/' . $ev['id']);
});

/* ---------- ingressos (lotes) ---------- */

route('POST', '/produtor/eventos/{id}/ingressos', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $color = null;
    if ($ev['adult']) {
        // área +18: Casal / Solteiro / Solteira com cores fixas
        $kind = input('kind');
        if (!isset(TICKET_KINDS[$kind])) {
            flash('error', 'Escolha Casal, Solteiro ou Solteira.');
            back();
        }
        $name = mb_substr(input('name') ?: '1º lote', 0, 80);
        $label = kind_label($kind);
    } else {
        // área geral: tipo livre definido pelo produtor
        $kind = 'geral';
        $name = mb_substr(input('name'), 0, 80);
        if (mb_strlen($name) < 2) {
            flash('error', 'Dê um nome ao ingresso (ex.: Inteira, Meia-entrada, VIP, Pista).');
            back();
        }
        $color = strtoupper((string) input('color'));
        if (!isset(GENERAL_COLORS[$color])) {
            $color = array_key_first(GENERAL_COLORS);
        }
        $label = $name;
    }
    $price = parse_money((string) input('price'));
    $qty = (int) input('quantity');
    if ($price < 0 || $qty < 1) {
        flash('error', 'Informe preço e quantidade.');
        back();
    }
    insert('ticket_types', [
        'event_id' => $ev['id'],
        'kind' => $kind,
        'name' => $name,
        'price_cents' => $price,
        'quantity' => $qty,
        'color' => $color,
        'active' => 1,
        'sort' => (int) scalar('SELECT COUNT(*) FROM ticket_types WHERE event_id = ?', [$ev['id']]),
    ]);
    flash('success', $label . ' adicionado.');
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=ingressos');
});

route('POST', '/produtor/ingressos/{id}', function ($id) {
    $t = one('SELECT * FROM ticket_types WHERE id = ?', [(int) $id]);
    if (!$t) {
        abort(404);
    }
    $ev = load_event_for_manager((int) $t['event_id']);
    $sold = (int) scalar("SELECT COUNT(*) FROM orders WHERE ticket_type_id = ? AND status IN ('paid','pending')", [$t['id']]);
    if (input('toggle')) {
        update('ticket_types', ['active' => $t['active'] ? 0 : 1], 'id = :id', ['id' => $t['id']]);
    } else {
        $qty = max($sold, (int) input('quantity'));
        $data = ['quantity' => $qty, 'name' => mb_substr(input('name') ?: $t['name'], 0, 80)];
        if (!$sold) {
            $data['price_cents'] = max(0, parse_money((string) input('price')));
        }
        update('ticket_types', $data, 'id = :id', ['id' => $t['id']]);
    }
    flash('success', 'Ingresso atualizado.');
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=ingressos');
});

/* ---------- fotos ---------- */

route('POST', '/produtor/eventos/{id}/fotos', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $files = $_FILES['photos'] ?? null;
    $n = 0;
    if ($files && is_array($files['name'])) {
        $count = (int) scalar('SELECT COUNT(*) FROM event_photos WHERE event_id = ?', [$ev['id']]);
        foreach ($files['name'] as $i => $name) {
            if ($count + $n >= 12) {
                break;
            }
            $f = ['name' => $name, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
            try {
                if ($path = save_image($f, 'photos')) {
                    insert('event_photos', ['event_id' => $ev['id'], 'path' => $path, 'created_at' => now()]);
                    $n++;
                }
            } catch (RuntimeException $e) {
                flash('error', $name . ': ' . $e->getMessage());
            }
        }
    }
    if ($n) {
        flash('success', "$n foto(s) adicionada(s).");
    }
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=fotos');
});

route('POST', '/produtor/fotos/{id}/remover', function ($id) {
    $p = one('SELECT * FROM event_photos WHERE id = ?', [(int) $id]);
    if (!$p) {
        abort(404);
    }
    $ev = load_event_for_manager((int) $p['event_id']);
    q('DELETE FROM event_photos WHERE id = ?', [$p['id']]);
    @unlink(ROOT . '/uploads/' . $p['path']);
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=fotos');
});

/* ---------- avisos aos participantes ---------- */

route('POST', '/produtor/eventos/{id}/avisos', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $body = mb_substr(input('body'), 0, 2000);
    if ($body !== '') {
        insert('announcements', ['event_id' => $ev['id'], 'body' => $body, 'created_at' => now()]);
        if (input('email')) {
            $emails = all("SELECT DISTINCT u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.event_id = ? AND o.status = 'paid'", [$ev['id']]);
            foreach ($emails as $r) {
                $subject = $ev['adult'] ? 'Novo aviso sobre seu ingresso' : 'Aviso: ' . $ev['title'];
                $text = $ev['adult'] ? "Você tem um novo aviso do produtor. Veja em Meus ingressos:\n" . url('/meus-ingressos') : $body . "\n\n" . event_url($ev);
                send_mail($r['email'], $subject, $text);
            }
        }
        flash('success', 'Aviso enviado aos participantes.');
    }
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=avisos');
});

route('GET', '/produtor/eventos/{id}/participantes.csv', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $rows = all(
        "SELECT t.holder_name, t.holder_cpf, t.label, t.code, t.checked_in_at, u.email, u.phone
           FROM tickets t JOIN orders o ON o.id = t.order_id JOIN users u ON u.id = o.user_id
          WHERE t.event_id = ? AND o.status = 'paid' ORDER BY t.holder_name",
        [$ev['id']]
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="participantes-' . $ev['id'] . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nome', 'CPF', 'Tipo', 'Código', 'Entrada', 'E-mail', 'Celular'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['holder_name'], fmt_cpf($r['holder_cpf']), $r['label'], $r['code'], fmt_datetime_short($r['checked_in_at']), $r['email'], $r['phone']], ';');
    }
    exit;
});

/* ---------- repasse ---------- */

route('POST', '/produtor/eventos/{id}/repasse', function ($id) {
    $ev = load_event_for_manager((int) $id);
    $producer = one('SELECT * FROM users WHERE id = ?', [$ev['producer_id']]);
    $cash = event_cash($ev);
    if (!$producer['pix_key']) {
        flash('error', 'Cadastre sua chave Pix em Financeiro antes de pedir o repasse.');
        redirect('/produtor/financeiro');
    }
    if (!$cash['released']) {
        flash('error', 'O caixa deste evento é liberado em ' . fmt_date($cash['release_at']) . '.');
        redirect('/produtor/eventos/' . $ev['id'] . '?aba=caixa');
    }
    if ($cash['available'] <= 0) {
        flash('error', 'Não há saldo disponível para repasse.');
        redirect('/produtor/eventos/' . $ev['id'] . '?aba=caixa');
    }
    insert('payouts', [
        'event_id' => $ev['id'],
        'producer_id' => $producer['id'],
        'amount_cents' => $cash['available'],
        'pix_key' => $producer['pix_key'],
        'status' => 'requested',
        'created_at' => now(),
    ]);
    flash('success', 'Repasse de ' . money($cash['available']) . ' solicitado. Ele será feito via Pix para a sua chave.');
    redirect('/produtor/eventos/' . $ev['id'] . '?aba=caixa');
});

route('GET', '/produtor/financeiro', function () {
    $u = require_role('producer', 'admin');
    view('producer/finance', [
        'u' => $u,
        'payouts' => all('SELECT p.*, e.title FROM payouts p JOIN events e ON e.id = p.event_id WHERE p.producer_id = ? ORDER BY p.id DESC', [$u['id']]),
    ]);
});

route('POST', '/produtor/financeiro', function () {
    $u = require_role('producer', 'admin');
    update('users', ['pix_key' => mb_substr(input('pix_key'), 0, 160) ?: null], 'id = :id', ['id' => $u['id']]);
    flash('success', 'Chave Pix salva.');
    redirect('/produtor/financeiro');
});

/* ---------- convites ---------- */

route('GET', '/produtor/convites', function () {
    $u = require_role('producer', 'admin');
    view('producer/invites', [
        'invites' => all('SELECT * FROM invites WHERE created_by = ? ORDER BY id DESC LIMIT 100', [$u['id']]),
        'members' => (int) scalar('SELECT COUNT(*) FROM users WHERE invited_by = ?', [$u['id']]),
    ]);
});

route('POST', '/produtor/convites', function () {
    $u = require_role('producer', 'admin');
    $days = (int) input('days');
    $inv = create_invite((int) $u['id'], (int) input('max_uses', 1), $days > 0 ? date('Y-m-d H:i:s', strtotime("+$days days")) : null, input('note'));
    flash('success', 'Convite criado: ' . $inv['code']);
    redirect('/produtor/convites');
});

/* ---------- equipe de portaria ---------- */

route('GET', '/produtor/equipe', function () {
    $u = require_role('producer');
    view('producer/staff', ['staff' => all("SELECT * FROM users WHERE role = 'staff' AND producer_id = ? AND status = 'active' ORDER BY name", [$u['id']])]);
});

route('POST', '/produtor/equipe', function () {
    $u = require_role('producer');
    $name = mb_substr(input('name'), 0, 160);
    $email = strtolower(input('email'));
    $pass = (string) input('password');
    if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        flash('error', 'Informe nome, e-mail válido e senha com pelo menos 8 caracteres.');
        redirect('/produtor/equipe');
    }
    if (scalar('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
        flash('error', 'Este e-mail já tem conta no Tô Dentro.');
        redirect('/produtor/equipe');
    }
    insert('users', [
        'role' => 'staff',
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'producer_id' => $u['id'],
        'status' => 'active',
        'created_at' => now(),
    ]);
    flash('success', "Acesso de portaria criado para $name.");
    redirect('/produtor/equipe');
});

route('POST', '/produtor/equipe/{id}/remover', function ($id) {
    $u = require_role('producer');
    update('users', ['status' => 'blocked'], "id = :id AND role = 'staff' AND producer_id = :pid", ['id' => (int) $id, 'pid' => $u['id']]);
    flash('success', 'Acesso removido.');
    redirect('/produtor/equipe');
});
