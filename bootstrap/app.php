<?php

use App\Http\Middleware\EnsureAdultUnlocked;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\Prelaunch;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            Prelaunch::class,
        ]);
        // o pré-lançamento decide antes do login (senão rotas protegidas redirecionam em vez de 404)
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: Prelaunch::class);
        $middleware->alias([
            'role' => EnsureRole::class,
            'adult' => EnsureAdultUnlocked::class,
        ]);
        // O Asaas chama o webhook sem token CSRF (autenticado pelo header)
        $middleware->validateCsrfTokens(except: ['webhook/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
