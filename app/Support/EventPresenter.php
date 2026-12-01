<?php

namespace App\Support;

use App\Models\City;
use App\Models\Event;
use App\Models\Region;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Monta listas e cartões de eventos para o front (área geral e +18 usam o mesmo formato). */
final class EventPresenter
{
    public static function shortRegion(?string $name): string
    {
        return trim(preg_replace('/\s*\(.*\)$/', '', (string) $name));
    }

    /** @return array<string, mixed> */
    public static function card(Event $e): array
    {
        $types = $e->ticketTypes->where('active', true);
        $min = $types->min('price_cents');

        return [
            'id' => $e->id,
            'title' => $e->title,
            'url' => $e->publicUrl(),
            'cover' => $e->coverUrl(),
            'starts_at' => $e->localIso(),
            'min_age' => $e->min_age,
            'place' => $e->neighborhood ?: self::shortRegion($e->region?->name),
            'city' => $e->city ? $e->city->name.'/'.$e->city->state : null,
            'colors' => $types->map->displayColor()->unique()->take(6)->values(),
            'min_price' => $min === null ? null : (int) $min,
        ];
    }

    /**
     * Lista de eventos por cidade/região/data.
     *
     * @return array<string, mixed>
     */
    public static function listing(Request $request, bool $adult, ?User $u, ?City $fixed = null): array
    {
        $upcoming = fn () => Event::query()->published()->area($adult)->where('ends_at', '>', now());

        // só aparecem no filtro as cidades com evento à venda nesta área
        $places = City::query()
            ->whereIn('id', $upcoming()->select('city_id'))
            ->withCount(['events as upcoming' => fn ($q) => $q->published()->area($adult)->where('ends_at', '>', now())])
            ->orderBy('state')->orderBy('name')
            ->get(['id', 'name', 'state', 'slug']);

        // cidade escolhida: página da cidade > ?cidade= > cidade do cadastro (se tiver evento) > Brasil todo
        $city = $fixed;
        if (! $city && $request->filled('cidade')) {
            $city = ctype_digit((string) $request->query('cidade')) ? City::find($request->integer('cidade')) : null;
        } elseif (! $city && $u?->city_id && ! $request->filled('uf')) {
            $city = $places->firstWhere('id', $u->city_id);
        }
        $uf = ! $city && in_array(strtoupper((string) $request->query('uf')), BrTimezones::STATES, true)
            ? strtoupper((string) $request->query('uf')) : null;

        $regionId = $city ? ($request->integer('regiao') ?: null) : null;
        $when = in_array($request->query('quando'), ['fds', 'semana'], true) ? $request->query('quando') : null;

        $q = $upcoming()
            ->with(['region', 'ticketTypes', 'city:id,name,state,timezone'])
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($uf, fn ($q) => $q->whereIn('city_id', City::where('state', $uf)->select('id')))
            ->orderBy('starts_at');

        if ($regionId) {
            $q->where('region_id', $regionId);
        }
        $today = CarbonImmutable::now();
        if ($when === 'semana') {
            $q->where('starts_at', '<=', $today->addDays(7)->endOfDay());
        } elseif ($when === 'fds') {
            // semana fixa de segunda a domingo (com locale pt-BR o Carbon começaria no domingo)
            $friday = $today->startOfWeek(CarbonImmutable::MONDAY)->addDays(4);
            $q->whereBetween('starts_at', [$friday->startOfDay(), $friday->addDays(2)->endOfDay()]);
        }

        $info = fn (City $c) => ['id' => $c->id, 'name' => $c->name, 'state' => $c->state, 'url' => $c->url()];

        return [
            'places' => $places->map(fn (City $c) => $info($c) + ['count' => (int) $c->upcoming])->values(),
            'city' => $city ? $info($city) : null,
            'uf' => $uf,
            'fixedCity' => $fixed !== null,
            'regions' => $city
                ? Region::where('city_id', $city->id)->orderBy('sort')->get(['id', 'name'])
                    ->map(fn ($r) => ['id' => $r->id, 'name' => self::shortRegion($r->name)])
                : [],
            'regionId' => $regionId,
            'when' => $when,
            'events' => $q->limit(200)->get()->map(fn (Event $e) => self::card($e)),
            'adultArea' => $adult,
        ];
    }
}
