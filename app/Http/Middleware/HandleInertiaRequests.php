<?php

namespace App\Http\Middleware;

use App\Services\AdultArea;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $u = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // só o necessário para o front; nada de CPF, PIN ou dados de pagamento
                'user' => $u ? [
                    'id' => $u->id,
                    'name' => $u->name,
                    'first_name' => strtok($u->name, ' '),
                    'email' => $u->email,
                    'role' => $u->role,
                    'adult_access' => (bool) $u->adult_access,
                    'email_verified_at' => $u->email_verified_at,
                ] : null,
                'adultUnlocked' => fn () => AdultArea::peek($u),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'catalog' => Catalog::forFrontend(),
        ];
    }
}
