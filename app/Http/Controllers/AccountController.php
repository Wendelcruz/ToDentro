<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Ticket;
use App\Rules\Cpf;
use App\Support\Br;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $u = $request->user();

        return Inertia::render('account/Edit', [
            'account' => [
                'name' => $u->name,
                'email' => $u->email,
                'cpf' => $u->cpf ? Br::maskCpf($u->cpf) : null,
                'birth_date' => $u->birth_date?->toDateString(),
                'phone' => $u->phone,
                'city_id' => $u->city_id,
                'role' => $u->role,
                'producer_request' => $u->producer_request,
                'adult_access' => $u->adult_access,
            ],
            'cities' => City::where('active', true)->orderBy('name')->get(['id', 'name', 'state']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $u = $request->user();
        $request->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name'))),
            'phone' => Br::digits($request->input('phone')),
            'cpf' => Br::digits($request->input('cpf')) ?: null,
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:160', 'regex:/\S+\s+\S+/'],
            'phone' => ['required', 'digits_between:10,11'],
            'city_id' => ['nullable', Rule::exists('cities', 'id')->where('active', true)],
            // CPF só pode ser informado uma vez (quem ainda não tem)
            'cpf' => $u->cpf ? ['prohibited'] : ['nullable', new Cpf, Rule::unique('users', 'cpf')],
            'want_producer' => ['boolean'],
        ], [
            'name.regex' => 'Informe seu nome completo.',
            'phone.digits_between' => 'Informe um celular com DDD.',
            'cpf.unique' => 'Este CPF já está cadastrado em outra conta.',
        ]);

        $u->fill([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'city_id' => $data['city_id'] ?? null,
        ]);
        if (! $u->cpf && ! empty($data['cpf'])) {
            $u->cpf = $data['cpf'];
        }
        if (! $u->hasRole('producer', 'admin')) {
            $u->producer_request = $request->boolean('want_producer');
        }
        $u->save();

        return back()->with('success', 'Dados atualizados.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::min(8), 'confirmed'],
        ], ['current_password.current_password' => 'Senha atual incorreta.']);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('success', 'Senha alterada.');
    }

    /** LGPD: anonimiza os dados pessoais e mantém o histórico financeiro. */
    public function destroy(Request $request): RedirectResponse
    {
        $u = $request->user();
        if ($u->isAdmin()) {
            return back()->with('error', 'A conta de administrador não pode ser excluída por aqui.');
        }
        $request->validate(['password' => ['required', 'current_password']], [
            'password.current_password' => 'Senha incorreta.',
        ]);
        $future = $u->orders()->where('status', 'paid')
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>', now()))->exists();
        if ($future) {
            return back()->with('error', 'Você tem ingressos para eventos que ainda não aconteceram. Cancele-os ou aguarde o evento para excluir a conta.');
        }

        DB::transaction(function () use ($u) {
            $u->forceFill([
                'name' => 'Conta excluída',
                'email' => 'excluido-'.$u->id.'@todentro.invalid',
                'cpf' => null,
                'phone' => null,
                'birth_date' => null,
                'pix_key' => null,
                'adult_access' => false,
                'adult_pin_hash' => null,
                'password' => Hash::make(Str::random(40)),
                'remember_token' => null,
                'status' => 'deleted',
            ])->save();
            Ticket::whereIn('order_id', $u->orders()->select('id'))
                ->update(['holder_name' => 'Conta excluída', 'holder_cpf' => null]);
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')->with('success', 'Sua conta foi excluída.');
    }
}
