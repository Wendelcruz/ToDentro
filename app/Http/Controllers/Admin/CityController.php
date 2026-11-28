<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CityController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Cities', [
            'cities' => City::with(['regions' => fn ($q) => $q->orderBy('sort')->withCount('events')])
                ->orderByDesc('active')->orderBy('name')->get()
                ->map(fn (City $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'state' => $c->state,
                    'active' => $c->active,
                    'regions' => $c->regions->map(fn (Region $r) => ['id' => $r->id, 'name' => $r->name, 'events' => $r->events_count]),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['state' => strtoupper((string) $request->input('state'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'size:2', 'alpha'],
        ], [], ['name' => 'cidade', 'state' => 'UF']);
        City::create($data + ['active' => false]);

        return back()->with('success', "{$data['name']} adicionada (desativada). Ative quando for lançar lá.");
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
}
