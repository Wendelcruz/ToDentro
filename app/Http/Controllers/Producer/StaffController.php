<?php

namespace App\Http\Controllers\Producer;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Logins de portaria: só leem ingressos dos eventos deste produtor. */
class StaffController extends ProducerController
{
    public function index(Request $request): Response
    {
        return Inertia::render('producer/Staff', [
            'staff' => User::where('role', 'staff')->where('producer_id', $request->user()->id)->where('status', 'active')
                ->orderBy('name')->get(['id', 'name', 'email', 'created_at']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
        ], ['email.unique' => 'Este e-mail já tem conta no Tô Dentro.'], ['name' => 'nome']);

        $member = User::create([
            'role' => 'staff',
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'producer_id' => $request->user()->id,
            'status' => 'active',
        ]);
        $member->forceFill(['email_verified_at' => now()])->save();

        return back()->with('success', "Acesso de portaria criado para {$data['name']}.");
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role === 'staff' && $member->producer_id === $request->user()->id, 404);
        $member->update(['status' => 'blocked']);

        return back()->with('success', 'Acesso removido.');
    }
}
