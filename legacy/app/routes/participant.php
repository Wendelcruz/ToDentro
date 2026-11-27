<?php
declare(strict_types=1);

/* ---------- compra ---------- */

route('POST', '/evento/{id}/comprar', function ($id) {
    $u = require_login();
    $ev = one("SELECT * FROM events WHERE id = ? AND status = 'published'", [(int) $id]);
    if (!$ev || strtotime($ev['ends_at']) < time()) {
        abort(404);
    }
    if ($ev['adult']) {
        require_adult();
    }
    $type = one('SELECT * FROM ticket_types WHERE id = ? AND event_id = ? AND active = 1', [(int) input('ticket_type_id'), $ev['id']]);
    if (!$type) {
        flash('error', 'Escolha um tipo de ingresso.');
        redirect(event_url($ev));
    }
    if (!$u['cpf']) {
        flash('error', 'Complete seu CPF em Minha conta antes de comprar.');
        redirect('/conta');
    }
    $partnerName = $partnerCpf = null;
    if ($ev['adult'] && $type['kind'] === 'casal') {
        $partnerName = mb_substr(preg_replace('/\s+/', ' ', input('partner_name')), 0, 160);
        $partnerCpf = only_digits(input('partner_cpf'));
        if (mb_strlen($partnerName) < 5 || !str_contains($partnerName, ' ')) {
            flash('error', 'Informe o nome completo do seu par.');
            redirect(event_url($ev) . '#ingressos');
        }
        if (!valid_cpf($partnerCpf) || $partnerCpf === $u['cpf']) {
            flash('error', 'Informe um CPF válido para o seu par.');
            redirect(event_url($ev) . '#ingressos');
        }
        if (!input('partner_adult')) {
            flash('error', 'Confirme que o seu par tem 18 anos ou mais.');
            redirect(event_url($ev) . '#ingressos');
        }
    }
    try {
        $order = create_order($u, $ev, $type, $partnerName, $partnerCpf);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect(event_url($ev) . '#ingressos');
    }
    if ($order['status'] === 'paid') {
        redirect('/pedido/' . $order['id']);
    }
    redirect($order['pay_url']);
});

function load_own_order(int $id): array
{
    $u = require_login();
    $o = one('SELECT * FROM orders WHERE id = ?', [$id]);
    if (!$o || ((int) $o['user_id'] !== (int) $u['id'] && $u['role'] !== 'admin')) {
        abort(404);
    }
    if (scalar('SELECT adult FROM events WHERE id = ?', [$o['event_id']])) {
        require_adult();
    }
    return $o;
}

route('GET', '/pedido/{id}', function ($id) {
    $o = load_own_order((int) $id);
    $ev = one('SELECT * FROM events WHERE id = ?', [$o['event_id']]);
    view('order', [
        'o' => $o,
        'ev' => $ev,
        'type' => one('SELECT * FROM ticket_types WHERE id = ?', [$o['ticket_type_id']]),
        'tickets' => all('SELECT * FROM tickets WHERE order_id = ?', [$o['id']]),
        'refundable' => order_refundable($o, $ev),
    ]);
});

route('POST', '/pedido/{id}/cancelar', function ($id) {
    $o = load_own_order((int) $id);
    $ev = one('SELECT * FROM events WHERE id = ?', [$o['event_id']]);
    if (!order_refundable($o, $ev)) {
        flash('error', 'Este pedido não pode mais ser cancelado pelo site. Fale com o suporte.');
        redirect('/pedido/' . $o['id']);
    }
    try {
        refund_order($o);
        flash('success', 'Pedido cancelado. O valor total, incluindo a taxa, será devolvido pela mesma forma de pagamento.');
    } catch (Throwable $e) {
        error_log((string) $e);
        flash('error', 'Não foi possível estornar agora. Tente de novo ou fale com o suporte.');
    }
    redirect('/pedido/' . $o['id']);
});

/* ---------- pagamento de teste (só no modo simulado) ---------- */

route('GET', '/pagamento-teste/{id}', function ($id) {
    if (gateway()->name() !== 'simulado') {
        abort(404);
    }
    $o = load_own_order((int) $id);
    view('pay_test', ['o' => $o, 'ev' => one('SELECT * FROM events WHERE id = ?', [$o['event_id']])]);
});

route('POST', '/pagamento-teste/{id}', function ($id) {
    if (gateway()->name() !== 'simulado') {
        abort(404);
    }
    $o = load_own_order((int) $id);
    if ($o['status'] === 'pending') {
        mark_order_paid((int) $o['id']);
    }
    redirect('/pedido/' . $o['id']);
});

/* ---------- meus ingressos ---------- */

route('GET', '/meus-ingressos', function () {
    $u = require_login();
    $orders = all(
        "SELECT o.*, e.title, e.starts_at, e.ends_at, e.slug, e.cover, e.adult, t.kind, t.name AS type_name
           FROM orders o JOIN events e ON e.id = o.event_id JOIN ticket_types t ON t.id = o.ticket_type_id
          WHERE o.user_id = ? AND o.status IN ('paid','pending','refunded')
          ORDER BY e.starts_at DESC",
        [$u['id']]
    );
    // discrição: ingressos da área +18 só aparecem com a área desbloqueada
    $unlocked = adult_unlocked();
    $hiddenAdult = 0;
    if (!$unlocked) {
        $hiddenAdult = count(array_filter($orders, fn($o) => $o['adult'] && $o['status'] === 'paid'));
        $orders = array_values(array_filter($orders, fn($o) => !$o['adult']));
    }
    $tickets = [];
    foreach ($orders as $o) {
        $tickets[$o['id']] = all('SELECT * FROM tickets WHERE order_id = ?', [$o['id']]);
    }
    $eventIds = array_unique(array_column(array_filter($orders, fn($o) => $o['status'] === 'paid'), 'event_id'));
    $ann = [];
    if ($eventIds) {
        $in = implode(',', array_map('intval', $eventIds));
        $ann = all("SELECT a.*, e.title FROM announcements a JOIN events e ON e.id = a.event_id WHERE a.event_id IN ($in) ORDER BY a.id DESC LIMIT 10");
    }
    view('my_tickets', ['orders' => $orders, 'tickets' => $tickets, 'announcements' => $ann, 'hiddenAdult' => $hiddenAdult, 'unlocked' => $unlocked]);
});

route('GET', '/ingresso/{code}', function ($code) {
    $u = require_login();
    $t = one(
        "SELECT t.*, o.user_id, o.status AS order_status, e.title, e.starts_at, e.address, e.neighborhood, e.id AS ev_id, e.adult
           FROM tickets t JOIN orders o ON o.id = t.order_id JOIN events e ON e.id = t.event_id
          WHERE t.code = ?",
        [$code]
    );
    if (!$t || ((int) $t['user_id'] !== (int) $u['id'] && $u['role'] !== 'admin')) {
        abort(404);
    }
    if ($t['adult']) {
        require_adult();
    }
    view('ticket', ['t' => $t], 'layout_bare');
});

/* ---------- conta ---------- */

route('GET', '/conta', function () {
    $u = require_login();
    view('account', ['u' => $u, 'cities' => all('SELECT * FROM cities WHERE active = 1 ORDER BY name')]);
});

route('POST', '/conta', function () {
    $u = require_login();
    $data = [
        'name' => mb_substr(preg_replace('/\s+/', ' ', input('name')), 0, 160) ?: $u['name'],
        'phone' => only_digits(input('phone')) ?: $u['phone'],
        'city_id' => (int) input('city_id') ?: $u['city_id'],
    ];
    if (!$u['cpf'] && input('cpf')) {
        $cpf = only_digits(input('cpf'));
        if (!valid_cpf($cpf) || scalar('SELECT COUNT(*) FROM users WHERE cpf = ?', [$cpf])) {
            flash('error', 'CPF inválido ou já cadastrado.');
            redirect('/conta');
        }
        $data['cpf'] = $cpf;
    }
    $new = (string) input('new_password');
    if ($new !== '') {
        if (!password_verify((string) input('password'), $u['password_hash'])) {
            flash('error', 'Senha atual incorreta.');
            redirect('/conta');
        }
        if (strlen($new) < 8) {
            flash('error', 'A nova senha precisa ter pelo menos 8 caracteres.');
            redirect('/conta');
        }
        $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
    }
    if (!in_array($u['role'], ['producer', 'admin'], true)) {
        $data['producer_request'] = input('want_producer') ? 1 : 0;
    }
    update('users', $data, 'id = :id', ['id' => $u['id']]);
    flash('success', 'Dados atualizados.');
    redirect('/conta');
});

/** LGPD: exclusão da conta (anonimiza os dados pessoais e mantém o histórico financeiro). */
route('POST', '/conta/excluir', function () {
    $u = require_login();
    if ($u['role'] === 'admin') {
        flash('error', 'A conta de administrador não pode ser excluída por aqui.');
        redirect('/conta');
    }
    $future = (int) scalar(
        "SELECT COUNT(*) FROM orders o JOIN events e ON e.id = o.event_id
          WHERE o.user_id = ? AND o.status = 'paid' AND e.ends_at > ?",
        [$u['id'], now()]
    );
    if ($future) {
        flash('error', 'Você tem ingressos para eventos que ainda não aconteceram. Cancele-os ou aguarde o evento para excluir a conta.');
        redirect('/conta');
    }
    if (!password_verify((string) input('password'), $u['password_hash'])) {
        flash('error', 'Senha incorreta.');
        redirect('/conta');
    }
    update('users', [
        'name' => 'Conta excluída',
        'email' => 'excluido-' . $u['id'] . '@todentro.invalid',
        'cpf' => null,
        'phone' => null,
        'birth_date' => null,
        'pix_key' => null,
        'password_hash' => password_hash(random_bytes(16), PASSWORD_DEFAULT),
        'status' => 'deleted',
    ], 'id = :id', ['id' => $u['id']]);
    q("UPDATE tickets SET holder_name = 'Conta excluída', holder_cpf = NULL WHERE order_id IN (SELECT id FROM orders WHERE user_id = ?)", [$u['id']]);
    logout_user();
    flash('success', 'Sua conta foi excluída.');
    redirect('/entrar');
});

/* ---------- suporte ---------- */

function support_can_access(array $u, array $thread): bool
{
    if ($u['role'] === 'admin' || (int) $thread['user_id'] === (int) $u['id']) {
        return true;
    }
    if ($thread['event_id'] && $u['role'] === 'producer') {
        return (int) scalar('SELECT producer_id FROM events WHERE id = ?', [$thread['event_id']]) === (int) $u['id'];
    }
    return false;
}

route('GET', '/suporte', function () {
    $u = require_login();
    if ($u['role'] === 'admin') {
        $threads = all('SELECT s.*, u.name AS user_name, e.title AS event_title, COALESCE(e.adult, 0) AS event_adult FROM support_threads s JOIN users u ON u.id = s.user_id LEFT JOIN events e ON e.id = s.event_id ORDER BY s.status = \'closed\', s.updated_at DESC LIMIT 200');
    } elseif ($u['role'] === 'producer') {
        $threads = all('SELECT s.*, u.name AS user_name, e.title AS event_title, COALESCE(e.adult, 0) AS event_adult FROM support_threads s JOIN users u ON u.id = s.user_id LEFT JOIN events e ON e.id = s.event_id WHERE s.user_id = ? OR e.producer_id = ? ORDER BY s.status = \'closed\', s.updated_at DESC', [$u['id'], $u['id']]);
    } else {
        $threads = all('SELECT s.*, u.name AS user_name, e.title AS event_title, COALESCE(e.adult, 0) AS event_adult FROM support_threads s JOIN users u ON u.id = s.user_id LEFT JOIN events e ON e.id = s.event_id WHERE s.user_id = ? ORDER BY s.updated_at DESC', [$u['id']]);
    }
    $myEvents = all("SELECT DISTINCT e.id, e.title, e.adult FROM orders o JOIN events e ON e.id = o.event_id WHERE o.user_id = ? AND o.status IN ('paid','refunded') ORDER BY e.starts_at DESC", [$u['id']]);
    if ($u['role'] === 'participant' && !adult_unlocked()) {
        $myEvents = array_values(array_filter($myEvents, fn($e) => !$e['adult']));
        $threads = array_values(array_filter($threads, fn($t) => !$t['event_adult']));
    }
    view('support/index', ['threads' => $threads, 'myEvents' => $myEvents, 'preEvent' => (int) input('evento')]);
});

route('POST', '/suporte', function () {
    $u = require_login();
    $subject = mb_substr(input('subject'), 0, 160);
    $body = mb_substr(input('body'), 0, 5000);
    $eventId = (int) input('event_id') ?: null;
    if ($eventId && !scalar("SELECT COUNT(*) FROM orders WHERE user_id = ? AND event_id = ?", [$u['id'], $eventId])) {
        $eventId = null;
    }
    if ($subject === '' || $body === '') {
        flash('error', 'Preencha o assunto e a mensagem.');
        redirect('/suporte');
    }
    $id = insert('support_threads', ['user_id' => $u['id'], 'event_id' => $eventId, 'subject' => $subject, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
    insert('support_messages', ['thread_id' => $id, 'user_id' => $u['id'], 'body' => $body, 'created_at' => now()]);
    redirect('/suporte/' . $id);
});

route('GET', '/suporte/{id}', function ($id) {
    $u = require_login();
    $t = one('SELECT s.*, e.title AS event_title, e.adult AS event_adult FROM support_threads s LEFT JOIN events e ON e.id = s.event_id WHERE s.id = ?', [(int) $id]);
    if (!$t || !support_can_access($u, $t)) {
        abort(404);
    }
    if ($t['event_adult'] && $u['role'] === 'participant') {
        require_adult();
    }
    view('support/thread', [
        't' => $t,
        'messages' => all('SELECT m.*, u.name, u.role FROM support_messages m JOIN users u ON u.id = m.user_id WHERE m.thread_id = ? ORDER BY m.id', [$t['id']]),
    ]);
});

route('POST', '/suporte/{id}', function ($id) {
    $u = require_login();
    $t = one('SELECT * FROM support_threads WHERE id = ?', [(int) $id]);
    if (!$t || !support_can_access($u, $t)) {
        abort(404);
    }
    if (input('close')) {
        update('support_threads', ['status' => 'closed', 'updated_at' => now()], 'id = :id', ['id' => $t['id']]);
        redirect('/suporte/' . $t['id']);
    }
    $body = mb_substr(input('body'), 0, 5000);
    if ($body !== '') {
        insert('support_messages', ['thread_id' => $t['id'], 'user_id' => $u['id'], 'body' => $body, 'created_at' => now()]);
        $status = (int) $t['user_id'] === (int) $u['id'] ? 'open' : 'answered';
        update('support_threads', ['status' => $status, 'updated_at' => now()], 'id = :id', ['id' => $t['id']]);
    }
    redirect('/suporte/' . $t['id']);
});
