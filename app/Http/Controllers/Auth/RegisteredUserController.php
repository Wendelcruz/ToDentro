<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\User;
use App\Rules\Cpf;
use App\Support\Br;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Register', [
            'cities' => City::where('active', true)->orderBy('name')->get(['id', 'name', 'state']),
            'hasInvite' => (bool) $request->session()->get('pending_invite'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name'))),
            'email' => strtolower(trim((string) $request->input('email'))),
            'cpf' => Br::digits($request->input('cpf')),
            'phone' => Br::digits($request->input('phone')),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:160', 'regex:/\S+\s+\S+/'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:'.User::class],
            'cpf' => ['required', new Cpf, 'unique:'.User::class],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'phone' => ['required', 'digits_between:10,11'],
            'city_id' => ['nullable', Rule::exists('cities', 'id')->where('active', true)],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'terms' => ['accepted'],
            'want_producer' => ['boolean'],
        ], [
            'name.regex' => 'Informe seu nome completo.',
            'birth_date.before_or_equal' => 'Para criar uma conta e comprar ingressos é preciso ter 18 anos ou mais.',
            'email.unique' => 'Já existe uma conta com este e-mail.',
            'cpf.unique' => 'Já existe uma conta com este CPF.',
            'phone.digits_between' => 'Informe um celular com DDD.',
            'terms.accepted' => 'Você precisa aceitar os termos e a política de privacidade.',
        ]);

        $user = User::create([
            'role' => 'participant',
            'name' => mb_substr($request->input('name'), 0, 160),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'cpf' => $request->input('cpf'),
            'birth_date' => $request->input('birth_date'),
            'phone' => $request->input('phone'),
            'city_id' => $request->input('city_id') ?: null,
            'producer_request' => $request->boolean('want_producer'),
            'status' => 'active',
            'terms_accepted_at' => now(),
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        if ($request->session()->has('pending_invite')) {
            return to_route('adult.gate');
        }

        return redirect()->intended(route('home', absolute: false))
            ->with('success', 'Conta criada. Bem-vindo ao Tô Dentro!');
    }
}
