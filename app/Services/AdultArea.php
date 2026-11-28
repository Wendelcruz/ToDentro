<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;

/**
 * Área +18 ("Privê"): para entrar é preciso conta 18+, ativar com um convite
 * e criar um PIN, pedido a cada sessão. Fecha sozinha após X minutos sem uso.
 */
class AdultArea
{
    private const KEY = 'adult_until';

    public static function unlocked(?User $u): bool
    {
        if (! $u) {
            return false;
        }
        if ($u->isAdmin()) {
            return true;
        }
        if (! $u->adult_access) {
            return false;
        }
        $until = (int) session(self::KEY, 0);
        if ($until < time()) {
            session()->forget(self::KEY);

            return false;
        }
        self::unlock(); // renova o tempo a cada uso

        return true;
    }

    /** Consulta sem renovar o tempo (para menus e listas fora da área +18). */
    public static function peek(?User $u): bool
    {
        if (! $u) {
            return false;
        }
        if ($u->isAdmin()) {
            return true;
        }

        return $u->adult_access && (int) session(self::KEY, 0) >= time();
    }

    public static function unlock(): void
    {
        session([self::KEY => time() + 60 * (int) config('todentro.adult_idle_minutes')]);
    }

    public static function lock(): void
    {
        session()->forget(self::KEY);
    }

    public static function validPin(string $pin): bool
    {
        return (bool) preg_match('/^\d{4,6}$/', $pin)
            && ! preg_match('/^(\d)\1+$/', $pin)
            && ! in_array($pin, ['1234', '12345', '123456', '4321', '54321', '654321'], true);
    }

    /** Produtor/admin dono pode ver o próprio evento +18 sem PIN. */
    public static function canSeeEvent(Event $ev, ?User $u): bool
    {
        $owner = $ev->isOwnedBy($u);
        if ($ev->status !== 'published' && ! $owner) {
            return false;
        }

        return ! $ev->adult || $owner || self::unlocked($u);
    }
}
