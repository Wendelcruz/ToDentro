<?php
declare(strict_types=1);

/* ---------- início ---------- */

route('GET', '/', function () {
    $u = user();
    view('home', list_events_page(false, $u));
});

/** Lista de eventos por cidade/região/data. $adult = área +18. */
function list_events_page(bool $adult, ?array $u): array
{
    $cities = all('SELECT * FROM cities WHERE active = 1 ORDER BY name');
    $cityId = (int) (input('cidade') ?: (($u['city_id'] ?? null) ?: ($cities[0]['id'] ?? 0)));
    $regionId = (int) input('regiao');
    $when = input('quando');

    $sql = "SELECT e.*, r.name AS region_name, c.name AS city_name
              FROM events e
              JOIN cities c ON c.id = e.city_id
              LEFT JOIN regions r ON r.id = e.region_id
             WHERE e.adult = ? AND e.status = 'published' AND c.active = 1 AND e.ends_at > ? AND e.city_id = ?";
    $params = [$adult ? 1 : 0, now(), $cityId];
    if ($regionId) {
        $sql .= ' AND e.region_id = ?';
        $params[] = $regionId;
    }
    if ($when === 'semana') {
        $sql .= ' AND e.starts_at < ?';
        $params[] = date('Y-m-d 23:59:59', strtotime('+7 days'));
    } elseif ($when === 'fds') {
        $fri = strtotime('friday this week');
        if (date('N') == 7) {
            $fri = strtotime('-2 days', strtotime('today'));
        }
        $sql .= ' AND e.starts_at BETWEEN ? AND ?';
        $params[] = date('Y-m-d 00:00:00', $fri);
        $params[] = date('Y-m-d 23:59:59', strtotime('+2 days', $fri));
    }
    $sql .= ' ORDER BY e.starts_at';
    return [
        'cities' => $cities,
        'cityId' => $cityId,
        'regions' => all('SELECT * FROM regions WHERE city_id = ? ORDER BY sort', [$cityId]),
        'regionId' => $regionId,
        'when' => $when,
        'events' => all($sql, $params),
        'adultArea' => $adult,
    ];
}

/* ---------- autenticação ---------- */

route('GET', '/entrar', function () {
    if (user()) {
        redirect('/');
    }
    view('auth/login', [], 'layout_bare');
});

route('POST', '/entrar', function () {
    $email = strtolower(input('email'));
    if (too_many_attempts($email)) {
        flash('error', 'Muitas tentativas. Aguarde 15 minutos e tente de novo.');
        redirect('/entrar');
    }
    $u = one("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
    if (!$u || !password_verify((string) input('password'), $u['password_hash'])) {
        record_attempt($email);
        keep_old();
        flash('error', 'E-mail ou senha incorretos.');
        redirect('/entrar');
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        update('users', ['password_hash' => password_hash((string) input('password'), PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]);
    }
    login_user($u);
    if (!empty($_SESSION['pending_invite'])) {
        redirect('/privado?convite=' . rawurlencode($_SESSION['pending_invite']));
    }
    $to = $_SESSION['intended'] ?? null;
    unset($_SESSION['intended']);
    if ($to && str_starts_with($to, '/') && !str_starts_with($to, '//')) {
        header('Location: ' . $to);
        exit;
    }
    redirect(match ($u['role']) {
        'producer' => '/produtor',
        'staff' => '/portaria',
        'admin' => '/admin',
        default => '/',
    });
});

route('POST', '/sair', function () {
    logout_user();
    redirect('/entrar');
});

/* ---------- convite +18 e cadastro ---------- */

/** Link exclusivo +18: guarda o convite e leva à ativação da área. */
route('GET', '/convite/{code}', function ($code) {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    $_SESSION['pending_invite'] = $code;
    if (user()) {
        redirect('/privado?convite=' . rawurlencode($code));
    }
    view('adult/invite_landing', ['code' => $code, 'valid' => (bool) find_valid_invite($code)], 'layout_bare');
});

route('GET', '/cadastro', function () {
    if (user()) {
        redirect('/');
    }
    view('auth/register', [
        'invite' => $_SESSION['pending_invite'] ?? null,
        'cities' => all('SELECT * FROM cities WHERE active = 1 ORDER BY name'),
    ], 'layout_bare');
});

route('POST', '/cadastro', function () {
    $fail = function (string $msg) {
        keep_old();
        flash('error', $msg);
        redirect('/cadastro');
    };
    $name = mb_substr(preg_replace('/\s+/', ' ', input('name')), 0, 160);
    $email = strtolower(input('email'));
    $cpf = only_digits(input('cpf'));
    $birth = input('birth_date');
    $phone = only_digits(input('phone'));
    $pass = (string) input('password');

    if (mb_strlen($name) < 5 || !str_contains($name, ' ')) {
        $fail('Informe seu nome completo.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fail('E-mail inválido.');
    }
    if (!valid_cpf($cpf)) {
        $fail('CPF inválido.');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth) || age_from($birth) < 18) {
        $fail('Para criar uma conta e comprar ingressos é preciso ter 18 anos ou mais.');
    }
    if (strlen($phone) < 10) {
        $fail('Informe um celular com DDD.');
    }
    if (strlen($pass) < 8) {
        $fail('A senha precisa ter pelo menos 8 caracteres.');
    }
    if ($pass !== input('password2')) {
        $fail('As senhas não conferem.');
    }
    if (!input('terms')) {
        $fail('Você precisa aceitar os termos e a política de privacidade.');
    }
    if (scalar('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
        $fail('Já existe uma conta com este e-mail.');
    }
    if (scalar('SELECT COUNT(*) FROM users WHERE cpf = ?', [$cpf])) {
        $fail('Já existe uma conta com este CPF.');
    }
    $id = insert('users', [
        'role' => 'participant',
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'cpf' => $cpf,
        'birth_date' => $birth,
        'phone' => $phone,
        'city_id' => (int) input('city_id') ?: null,
        'producer_request' => input('want_producer') ? 1 : 0,
        'status' => 'active',
        'terms_accepted_at' => now(),
        'created_at' => now(),
    ]);
    login_user(one('SELECT * FROM users WHERE id = ?', [$id]));
    if (!empty($_SESSION['pending_invite'])) {
        redirect('/privado?convite=' . rawurlencode($_SESSION['pending_invite']));
    }
    flash('success', 'Conta criada. Bem-vindo ao Tô Dentro!');
    $to = $_SESSION['intended'] ?? null;
    unset($_SESSION['intended']);
    if ($to && str_starts_with($to, '/') && !str_starts_with($to, '//')) {
        header('Location: ' . $to);
        exit;
    }
    redirect('/');
});

/* ---------- páginas legais ---------- */

route('GET', '/termos', fn() => view('legal/terms', [], user() ? 'layout' : 'layout_bare'));
route('GET', '/privacidade', fn() => view('legal/privacy', [], user() ? 'layout' : 'layout_bare'));

/* ---------- evento ---------- */

route('GET', '/evento/{ref}', function ($ref) {
    show_event_page((int) $ref, false);
});

function show_event_page(int $id, bool $adultRoute): void
{
    $u = user();
    $ev = one(
        "SELECT e.*, r.name AS region_name, c.name AS city_name, c.state, p.name AS producer_name
           FROM events e JOIN cities c ON c.id = e.city_id
           LEFT JOIN regions r ON r.id = e.region_id
           JOIN users p ON p.id = e.producer_id
          WHERE e.id = ?",
        [$id]
    );
    // um evento +18 nunca aparece pela rota geral (nem confirma que existe)
    if (!$ev || (bool) $ev['adult'] !== $adultRoute || !can_see_event($ev, $u)) {
        abort(404);
    }
    $isOwner = $u && ((int) $ev['producer_id'] === (int) $u['id'] || $u['role'] === 'admin');
    $types = all('SELECT * FROM ticket_types WHERE event_id = ? AND active = 1 ORDER BY sort, price_cents', [$id]);
    foreach ($types as &$t) {
        $t['available'] = ticket_type_available($t);
        $t['amounts'] = order_amounts((int) $t['price_cents'], $ev['fee_payer']);
    }
    unset($t);
    $hasTicket = $u && user_has_ticket((int) $u['id'], $id);
    view('event', [
        'ev' => $ev,
        'types' => $types,
        'photos' => all('SELECT * FROM event_photos WHERE event_id = ? ORDER BY id', [$id]),
        'hasTicket' => $hasTicket,
        'showAddress' => !$ev['address_hidden'] || $hasTicket || $isOwner,
        'announcements' => $hasTicket || $isOwner ? all('SELECT * FROM announcements WHERE event_id = ? ORDER BY id DESC', [$id]) : [],
        'isOwner' => $isOwner,
        'adultArea' => (bool) $ev['adult'],
    ]);
}

/* ---------- webhook ---------- */

route('POST', '/webhook/asaas', fn() => handle_asaas_webhook());

/* ---------- esqueci minha senha ---------- */

route('GET', '/esqueci-senha', fn() => view('auth/forgot', [], 'layout_bare'));

route('POST', '/esqueci-senha', function () {
    $email = strtolower(input('email'));
    if (too_many_attempts($email)) {
        flash('error', 'Muitas tentativas. Aguarde 15 minutos.');
        redirect('/esqueci-senha');
    }
    record_attempt($email);
    $u = one("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);
    if ($u) {
        $token = bin2hex(random_bytes(32));
        insert('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
        send_mail($u['email'], 'Redefinir sua senha', "Olá, {$u['name']}!\n\nPara criar uma nova senha, acesse (válido por 1 hora):\n" . url('/redefinir-senha/' . $token) . "\n\nSe não foi você, ignore este e-mail.");
    }
    flash('success', 'Se o e-mail estiver cadastrado, você vai receber um link para criar uma nova senha.');
    redirect('/entrar');
});

function find_reset(string $token): ?array
{
    return one('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now()]);
}

route('GET', '/redefinir-senha/{token}', function ($token) {
    if (!find_reset($token)) {
        flash('error', 'Link inválido ou expirado. Peça um novo.');
        redirect('/esqueci-senha');
    }
    view('auth/reset', ['token' => $token], 'layout_bare');
});

route('POST', '/redefinir-senha/{token}', function ($token) {
    $r = find_reset($token);
    if (!$r) {
        flash('error', 'Link inválido ou expirado. Peça um novo.');
        redirect('/esqueci-senha');
    }
    $pass = (string) input('password');
    if (strlen($pass) < 8 || $pass !== input('password2')) {
        flash('error', 'A senha precisa ter 8 caracteres ou mais e as duas precisam ser iguais.');
        redirect('/redefinir-senha/' . $token);
    }
    update('users', ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)], 'id = :id', ['id' => $r['user_id']]);
    update('password_resets', ['used_at' => now()], 'id = :id', ['id' => $r['id']]);
    flash('success', 'Senha alterada. Entre com a nova senha.');
    redirect('/entrar');
});
