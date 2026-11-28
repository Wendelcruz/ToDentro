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
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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
        // páginas de erro com a marca (em desenvolvimento, o erro 500 continua detalhado)
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            if ($request->expectsJson() || ! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }
            if ($status === 500 && config('app.debug')) {
                return $response;
            }
            if ($status === 419) {
                return back()->with('error', 'Sua sessão expirou por segurança. Tente de novo.');
            }

            return Inertia\Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
        });
    })->create();
