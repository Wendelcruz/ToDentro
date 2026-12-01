<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Support\BrTimezones;
use App\Support\EventPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CityController extends Controller
{
    /**
     * Busca de município para os campos de cidade (cadastro, conta, evento).
     * Aceita "belo hor", "sao paulo sp", "Itabira/MG". Sem acento e sem diferenciar maiúsculas.
     */
    public function search(Request $request): JsonResponse
    {
        $term = trim(Str::limit((string) $request->query('q'), 80, ''));
        $uf = null;
        if (preg_match('#^(.*?)[\s/,-]+([A-Za-z]{2})$#', $term, $m) && in_array(strtoupper($m[2]), BrTimezones::STATES, true)) {
            [$term, $uf] = [trim($m[1]), strtoupper($m[2])];
        }
        $slug = Str::slug($term);
        if (mb_strlen($slug) < 2) {
            return response()->json([]);
        }

        $base = City::query()->active()->when($uf, fn ($q) => $q->where('state', $uf));
        $prefix = (clone $base)->where('slug', 'like', $slug.'%')
            ->orderByRaw('slug = ? desc', [$slug])->orderBy('name')->limit(15)
            ->get(['id', 'name', 'state', 'timezone']);
        $rest = $prefix->count() < 15
            ? (clone $base)->where('slug', 'like', '%-'.$slug.'%')->whereNotIn('id', $prefix->pluck('id'))
                ->orderBy('name')->limit(15 - $prefix->count())->get(['id', 'name', 'state', 'timezone'])
            : collect();

        return response()->json($prefix->concat($rest)->values());
    }

    /** Página da cidade (/mg/belo-horizonte): eventos da área geral naquela cidade. */
    public function show(Request $request, string $uf, string $slug): Response
    {
        $city = City::query()->active()->where('state', strtoupper($uf))->where('slug', $slug)->firstOrFail();

        return Inertia::render('Home', EventPresenter::listing($request, false, $request->user(), $city));
    }
}
