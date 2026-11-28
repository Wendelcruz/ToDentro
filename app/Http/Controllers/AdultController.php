<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\User;
use App\Services\AdultArea;
use App\Support\EventPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Área +18 ("Privê"): totalmente separada da área geral. Para entrar é preciso
 * conta 18+, ativar com um convite exclusivo e criar um PIN, pedido a cada
 * sessão (fecha sozinha após X minutos sem uso).
 */
class AdultController extends Controller
{
    private const MAX_TRIES = 5;

    private const LOCK_SECONDS = 900;

    /** Link de convite: guarda o código e leva à porta da área. */
    public function invite(Request $request, string $code): RedirectResponse
    {
        $request->session()->put('pending_invite', Invite::normalize($code));

        return to_route('adult.gate');
    }

    /** Porta da área: mostra login, ativação ou PIN conforme o caso. */
    public function gate(Request $request): Response|RedirectResponse
    {
        $u = $request->user();
        $code = (string) $request->session()->get('pending_invite', '');

        if (! $u) {
            return Inertia::render('adult/Gate', [
                'step' => 'guest',
                'inviteValid' => $code !== '' && Invite::findValid($code) !== null,
                'hasInvite' => $code !== '',
            ]);
        }
        if (! $u->adult_access && ! $u->isAdmin()) {
            return Inertia::render('adult/Gate', [
                'step' => 'activate',
                'code' => $code,
                'age' => $u->age(),
                'hasCpf' => (bool) $u->cpf,
            ]);
        }
        if (AdultArea::unlocked($u)) {
            return $this->goBack($request);
        }

        return Inertia::render('adult/Gate', ['step' => 'pin']);
    }

    public function activate(Request $request): RedirectResponse
    {
        /** @var User $u */
        $u = $request->user();
        if ($u->adult_access) {
            return to_route('adult.gate');
        }
        if (! $u->cpf || ($u->age() ?? 0) < 18) {
            return to_route('adult.gate')->with('error', 'A área exclusiva é só para maiores de 18 anos com CPF cadastrado.');
        }
        $key = 'invite:'.$u->id;
        $this->ensureNotLocked($key, 'code');

        $request->merge(['code' => Invite::normalize($request->input('code'))]);
        $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'pin' => ['required', 'string', 'confirmed'],
            'confirm_adult' => ['accepted'],
        ], [
            'pin.confirmed' => 'Os PINs não conferem.',
            'confirm_adult.accepted' => 'Confirme que você tem 18 anos ou mais e aceita o conteúdo adulto.',
        ]);
        if (! AdultArea::validPin((string) $request->input('pin'))) {
            throw ValidationException::withMessages(['pin' => 'Crie um PIN de 4 a 6 números, sem sequências óbvias (como 1234 ou 1111).']);
        }
        $invite = Invite::findValid($request->input('code'));
        if (! $invite) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            throw ValidationException::withMessages(['code' => 'Convite inválido, expirado ou já utilizado.']);
        }

        try {
            DB::transaction(function () use ($invite, $u, $request) {
                $n = Invite::whereKey($invite->id)->whereColumn('uses', '<', 'max_uses')->increment('uses');
                if ($n !== 1) {
                    throw new RuntimeException('Convite esgotado.');
                }
                $u->forceFill([
                    'adult_access' => true,
                    'adult_pin_hash' => Hash::make((string) $request->input('pin')),
                    'adult_since' => now(),
                    'invited_by' => $u->invited_by ?: $invite->created_by,
                ])->save();
            });
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['code' => 'Convite inválido, expirado ou já utilizado.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('pending_invite');
        AdultArea::unlock();
        $request->session()->flash('success', 'Área exclusiva liberada. Guarde seu PIN: ele será pedido sempre que você entrar aqui.');

        return $this->goBack($request);
    }

    public function pin(Request $request): RedirectResponse
    {
        /** @var User $u */
        $u = $request->user();
        $key = 'pin:'.$u->id;
        $this->ensureNotLocked($key, 'pin');
        $request->validate(['pin' => ['required', 'string']]);

        if (! $u->adult_access || ! $u->adult_pin_hash || ! Hash::check((string) $request->input('pin'), $u->adult_pin_hash)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            throw ValidationException::withMessages(['pin' => 'PIN incorreto.']);
        }
        RateLimiter::clear($key);
        AdultArea::unlock();

        return $this->goBack($request);
    }

    public function lock(): RedirectResponse
    {
        AdultArea::lock();

        return to_route('home');
    }

    public function changePin(Request $request): RedirectResponse
    {
        $u = $request->user();
        abort_unless($u->adult_access, 404);
        $request->validate([
            'password' => ['required', 'current_password'],
            'pin' => ['required', 'string', 'confirmed'],
        ], [
            'password.current_password' => 'Senha da conta incorreta.',
            'pin.confirmed' => 'Os PINs não conferem.',
        ]);
        if (! AdultArea::validPin((string) $request->input('pin'))) {
            throw ValidationException::withMessages(['pin' => 'PIN inválido: 4 a 6 números, sem sequências óbvias.']);
        }
        $u->forceFill(['adult_pin_hash' => Hash::make((string) $request->input('pin'))])->save();

        return back()->with('success', 'PIN da área exclusiva alterado.');
    }

    /** Remove o próprio acesso à área +18. */
    public function leave(Request $request): RedirectResponse
    {
        $u = $request->user();
        $future = $u->orders()->where('status', 'paid')
            ->whereHas('event', fn ($q) => $q->where('adult', true)->where('ends_at', '>', now()))->exists();
        if ($future) {
            return back()->with('error', 'Você tem ingressos para eventos da área exclusiva que ainda não aconteceram.');
        }
        $u->forceFill(['adult_access' => false, 'adult_pin_hash' => null])->save();
        AdultArea::lock();

        return back()->with('success', 'Seu acesso à área exclusiva foi removido.');
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Home', EventPresenter::listing($request, true, $request->user()));
    }

    private function ensureNotLocked(string $key, string $field): void
    {
        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            $min = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages([$field => "Muitas tentativas erradas. Tente de novo em {$min} min."]);
        }
    }

    private function goBack(Request $request): RedirectResponse
    {
        $to = (string) $request->session()->pull('adult_intended', '');
        if (! str_starts_with($to, '/') || str_starts_with($to, '//')) {
            return to_route('adult.index');
        }

        return redirect($to);
    }
}
