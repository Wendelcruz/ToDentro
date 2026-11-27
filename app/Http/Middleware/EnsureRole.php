<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('role:producer,admin') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $u = $request->user();
        abort_unless($u && $u->hasRole(...$roles), 403, 'Esta área não está disponível para o seu perfil.');

        return $next($request);
    }
}
