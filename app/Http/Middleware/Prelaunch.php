<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pré-lançamento: o público vê só a página "em breve" (o resto dá 404).
 * Exceções: webhook do pagamento e o link secreto de prévia.
 */
class Prelaunch
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('todentro.prelaunch')
            || $request->session()->get('preview')
            || $request->is('webhook/*', 'previa/*', 'up')) {
            return $next($request);
        }

        if ($request->is('/')) {
            return Inertia::render('ComingSoon')->toResponse($request);
        }

        abort(404);
    }
}
