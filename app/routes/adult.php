<?php
declare(strict_types=1);

/*
 * Área +18 ("Privê"): totalmente separada da área geral.
 * Para entrar é preciso: conta com 18+ anos, ativar com um link/código de convite
 * exclusivo e criar um PIN, que é pedido de novo a cada sessão (bloqueia sozinha
 * após 30 minutos sem uso).
 */

function adult_go_back(): never
{
    $to = $_SESSION['adult_intended'] ?? '/privado';
    unset($_SESSION['adult_intended']);
    if (!str_starts_with($to, '/') || str_starts_with($to, '//')) {
        $to = '/privado';
    }
    header('Location: ' . url($to));
    exit;
}

function valid_pin(string $pin): bool
{
    return (bool) preg_match('/^\d{4,6}$/', $pin) && !preg_match('/^(\d)\1+$/', $pin)
        && !in_array($pin, ['1234', '12345', '123456', '4321', '654321'], true);
}

route('GET', '/privado', function () {
    $u = user();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) (input('convite') ?: ($_SESSION['pending_invite'] ?? ''))));
    if (!$u) {
        view('adult/gate', ['code' => $code], 'layout_bare');
        return;
    }
    if (!$u['adult_access'] && $u['role'] !== 'admin') {
        $age = $u['birth_date'] ? age_from($u['birth_date']) : null;
        view('adult/activate', ['u' => $u, 'code' => $code, 'age' => $age], 'layout_bare');
        return;
    }
    if (!adult_unlocked()) {
        view('adult/pin', ['u' => $u], 'layout_bare');
        return;
    }
    view('home', list_events_page(true, $u));
});

route('POST', '/privado/ativar', function () {
    $u = require_login();
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) input('code')));
    $pin = (string) input('pin');
    $back = '/privado?convite=' . rawurlencode($code);

    if ($u['adult_access']) {
        redirect('/privado');
    }
    if (!$u['birth_date'] || age_from($u['birth_date']) < 18 || !$u['cpf']) {
        flash('error', 'A área exclusiva é só para maiores de 18 anos com CPF cadastrado.');
        redirect('/privado');
    }
    if (too_many_attempts('invite:' . $u['id'])) {
        flash('error', 'Muitas tentativas. Aguarde 15 minutos.');
        redirect($back);
    }
    $invite = find_valid_invite($code);
    if (!$invite) {
        record_attempt('invite:' . $u['id']);
        flash('error', 'Convite inválido, expirado ou já utilizado.');
        redirect($back);
    }
    if (!valid_pin($pin)) {
        flash('error', 'Crie um PIN de 4 a 6 números, sem sequências óbvias (como 1234 ou 1111).');
        redirect($back);
    }
    if ($pin !== input('pin2')) {
        flash('error', 'Os PINs não conferem.');
        redirect($back);
    }
    if (!input('confirm_adult')) {
        flash('error', 'Confirme que você tem 18 anos ou mais e aceita o conteúdo adulto.');
        redirect($back);
    }
    tx(function () use ($invite, $u, $pin) {
        $n = q('UPDATE invites SET uses = uses + 1 WHERE id = ? AND uses < max_uses', [$invite['id']])->rowCount();
        if ($n !== 1) {
            throw new RuntimeException('Convite esgotado.');
        }
        update('users', [
            'adult_access' => 1,
            'adult_pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
            'adult_since' => now(),
            'invited_by' => $u['invited_by'] ?: $invite['created_by'],
        ], 'id = :id', ['id' => $u['id']]);
    });
    unset($_SESSION['pending_invite']);
    unlock_adult();
    flash('success', 'Área exclusiva liberada. Guarde seu PIN: ele será pedido sempre que você entrar aqui.');
    adult_go_back();
});

route('POST', '/privado/pin', function () {
    $u = require_login();
    $key = 'pin:' . $u['id'];
    if (too_many_attempts($key)) {
        flash('error', 'Muitas tentativas erradas. A área fica bloqueada por 15 minutos.');
        redirect('/privado');
    }
    if (!$u['adult_pin_hash'] || !password_verify((string) input('pin'), $u['adult_pin_hash'])) {
        record_attempt($key);
        flash('error', 'PIN incorreto.');
        redirect('/privado');
    }
    unlock_adult();
    adult_go_back();
});

route('POST', '/privado/bloquear', function () {
    require_login();
    lock_adult();
    redirect('/');
});

route('POST', '/privado/trocar-pin', function () {
    $u = require_login();
    if (!$u['adult_access']) {
        redirect('/conta');
    }
    if (!password_verify((string) input('password'), $u['password_hash'])) {
        flash('error', 'Senha da conta incorreta.');
        redirect('/conta');
    }
    $pin = (string) input('pin');
    if (!valid_pin($pin) || $pin !== input('pin2')) {
        flash('error', 'PIN inválido ou os dois não conferem (4 a 6 números, sem sequências óbvias).');
        redirect('/conta');
    }
    update('users', ['adult_pin_hash' => password_hash($pin, PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]);
    flash('success', 'PIN da área exclusiva alterado.');
    redirect('/conta');
});

route('POST', '/privado/sair-da-area', function () {
    $u = require_login();
    $future = (int) scalar(
        "SELECT COUNT(*) FROM orders o JOIN events e ON e.id = o.event_id
          WHERE o.user_id = ? AND o.status = 'paid' AND e.adult = 1 AND e.ends_at > ?",
        [$u['id'], now()]
    );
    if ($future) {
        flash('error', 'Você tem ingressos para eventos da área exclusiva que ainda não aconteceram.');
        redirect('/conta');
    }
    update('users', ['adult_access' => 0, 'adult_pin_hash' => null], 'id = :id', ['id' => $u['id']]);
    lock_adult();
    flash('success', 'Seu acesso à área exclusiva foi removido.');
    redirect('/conta');
});

route('GET', '/privado/evento/{ref}', function ($ref) {
    $u = user();
    $ev = one('SELECT producer_id FROM events WHERE id = ? AND adult = 1', [(int) $ref]);
    $owner = $u && $ev && ((int) $ev['producer_id'] === (int) $u['id'] || $u['role'] === 'admin');
    if (!$owner) {
        require_adult();
    }
    show_event_page((int) $ref, true);
});
