<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Region;
use App\Support\BrTimezones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Os 5.570 municípios do IBGE já estão na base. Aqui o admin acha uma cidade,
 * corrige o fuso, desativa (some do site) e divide em regiões.
 */
class CityController extends Controller
{
    public function index(Request $request): Response
    {
        $term = trim((string) $request->query('q'));
        $uf = in_array(strtoupper((string) $request->query('uf')), BrTimezones::STATES, true) ? strtoupper((string) $request->query('uf')) : null;
        $searching = $term !== '' || $uf;

        $cities = City::query()
            ->withCount('events')
            ->with(['regions' => fn ($q) => $q->orderBy('sort')->withCount('events')])
            ->when($term !== '', fn ($q) => $q->where('slug', 'like', '%'.Str::slug($term).'%'))
            ->when($uf, fn ($q) => $q->where('state', $uf))
            // sem busca: só as cidades que importam (com eventos, regiões ou desativadas)
            ->when(! $searching, fn ($q) => $q->where(fn ($q) => $q->has('events')->orHas('regions')->orWhere('active', false)))
            ->orderByDesc('events_count')->orderBy('name')
            ->paginate(30)->withQueryString()
            ->through(fn (City $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'state' => $c->state,
                'active' => $c->active,
                'timezone' => $c->timezone,
                'events' => $c->events_count,
                'regions' => $c->regions->map(fn (Region $r) => ['id' => $r->id, 'name' => $r->name, 'events' => $r->events_count]),
            ]);

        return Inertia::render('admin/Cities', [
            'cities' => $cities,
            'filters' => ['q' => $term, 'uf' => $uf],
            'timezones' => self::timezoneOptions(),
            'total' => City::count(),
        ]);
    }

    public function update(Request $request, City $city): RedirectResponse
    {
        $data = $request->validate(['timezone' => ['required', Rule::in(array_keys(self::timezoneOptions()))]]);
        $city->update($data);

        return back()->with('success', "Fuso de {$city->name} atualizado.");
    }

    public function toggle(City $city): RedirectResponse
    {
        $city->update(['active' => ! $city->active]);

        return back()->with('success', $city->active ? "{$city->name} ativada." : "{$city->name} desativada.");
    }

    public function addRegion(Request $request, City $city): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']], [], ['name' => 'região']);
        $city->regions()->create(['name' => $data['name'], 'sort' => $city->regions()->count()]);

        return back()->with('success', 'Região adicionada.');
    }

    public function removeRegion(Region $region): RedirectResponse
    {
        if ($region->events()->exists()) {
            return back()->with('error', 'Há eventos nesta região; ela não pode ser removida.');
        }
        $region->delete();

        return back()->with('success', 'Região removida.');
    }

    /** Todos os fusos usados no Brasil, com o deslocamento atual: "UTC−4 · America/Manaus". */
    private static function timezoneOptions(): array
    {
        $zones = array_unique(array_merge(array_keys(BrTimezones::OPTIONS), array_values(BrTimezones::BY_STATE), ['America/Eirunepe']));
        $out = [];
        foreach ($zones as $z) {
            $h = Carbon::now($z)->utcOffset() / 60;
            $out[$z] = 'UTC'.($h < 0 ? '−' : '+').abs($h).' · '.str_replace(['America/', '_'], ['', ' '], $z);
        }
        asort($out, SORT_NATURAL);

        return $out;
    }
}
