<?php

namespace App\Http\Middleware;

use App\Services\AdultArea;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Exige a área +18 desbloqueada (convite + PIN); senão manda para a porta da área. */
class EnsureAdultUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AdultArea::unlocked($request->user())) {
            session(['adult_intended' => $request->getRequestUri()]);

            return redirect()->route('adult.gate');
        }

        return $next($request);
    }
}
