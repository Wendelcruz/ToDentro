<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Br;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $term = trim((string) $request->query('q'));
        $filter = (string) $request->query('filtro');

        $users = User::with('inviter:id,name')
            ->where('status', '<>', 'deleted')
            ->when($term !== '', function ($q) use ($term) {
                $digits = Br::digits($term);
                $q->where(function ($q) use ($term, $digits) {
                    $like = '%'.addcslashes($term, '%_\\').'%';
                    $q->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    if (strlen($digits) >= 3) {
                        $q->orWhere('cpf', 'like', $digits.'%');
                    }
                });
            })
            ->when($filter === 'pedidos', fn ($q) => $q->where('producer_request', true)->where('role', 'participant'))
            ->when(in_array($filter, ['admin', 'producer', 'staff', 'participant'], true), fn ($q) => $q->where('role', $filter))
            ->orderByDesc('producer_request')
            ->latest('id')
            ->limit(200)
            ->get();

        return Inertia::render('admin/Users', [
            'users' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'cpf' => Br::maskCpf($u->cpf),
                'phone' => $u->phone,
                'role' => $u->role,
                'status' => $u->status,
                'producer_request' => $u->producer_request,
                'adult_access' => $u->adult_access,
                'asaas_wallet_id' => $u->asaas_wallet_id,
                'infinitepay_handle' => $u->infinitepay_handle,
                'direct_payments' => $u->direct_payments,
                'inviter' => $u->inviter?->name,
                'created_at' => $u->created_at->toIso8601String(),
            ]),
            'q' => $term,
            'filter' => $filter,
            'me' => $request->user()->id,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id || $user->status === 'deleted') {
            return back()->with('error', 'Não é possível alterar este usuário.');
        }
        $data = $request->validate([
            'role' => ['sometimes', Rule::in(['admin', 'producer', 'participant'])],
            'status' => ['sometimes', Rule::in(['active', 'blocked'])],
            'reject_request' => ['sometimes', 'boolean'],
            'asaas_wallet_id' => ['sometimes', 'nullable', 'string', 'max:80'],
            'direct_payments' => ['sometimes', 'boolean'],
        ]);

        $changes = [];
        if (isset($data['role']) && $user->role !== 'staff') {
            $changes['role'] = $data['role'];
            if ($data['role'] === 'producer') {
                $changes['producer_request'] = false;
            }
        }
        if (! empty($data['reject_request'])) {
            $changes['producer_request'] = false;
        }
        if (isset($data['status'])) {
            $changes['status'] = $data['status'];
        }
        if (array_key_exists('asaas_wallet_id', $data)) {
            $changes['asaas_wallet_id'] = trim((string) $data['asaas_wallet_id']) ?: null;
        }
        if (array_key_exists('direct_payments', $data)) {
            if ($data['direct_payments'] && ($user->role !== 'producer' || ! $user->infinitepay_handle)) {
                return back()->with('error', 'Só produtor com InfiniteTag cadastrada pode receber direto.');
            }
            $changes['direct_payments'] = (bool) $data['direct_payments'];
        }
        $user->forceFill($changes)->save();

        return back()->with('success', 'Usuário atualizado.');
    }
}
