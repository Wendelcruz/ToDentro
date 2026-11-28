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
            'starts_at' => $e->starts_at->toIso8601String(),
            'min_age' => $e->min_age,
            'place' => $e->neighborhood ?: self::shortRegion($e->region?->name),
            'colors' => $types->map->displayColor()->unique()->take(6)->values(),
            'min_price' => $min === null ? null : (int) $min,
        ];
    }

    /**
     * Lista de eventos por cidade/região/data.
     *
     * @return array<string, mixed>
     */
    public static function listing(Request $request, bool $adult, ?User $u): array
    {
        $cities = City::where('active', true)->orderBy('name')->get(['id', 'name', 'state']);
        $cityId = (int) ($request->integer('cidade') ?: ($u?->city_id ?: $cities->first()?->id));
        if (! $cities->contains('id', $cityId)) {
            $cityId = (int) $cities->first()?->id;
        }
        $regionId = $request->integer('regiao') ?: null;
        $when = in_array($request->query('quando'), ['fds', 'semana'], true) ? $request->query('quando') : null;

        $q = Event::query()
            ->with(['region', 'ticketTypes'])
            ->published()
            ->area($adult)
            ->where('city_id', $cityId)
            ->where('ends_at', '>', now())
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

        return [
            'cities' => $cities,
            'cityId' => $cityId,
            'regions' => Region::where('city_id', $cityId)->orderBy('sort')->get(['id', 'name'])
                ->map(fn ($r) => ['id' => $r->id, 'name' => self::shortRegion($r->name)]),
            'regionId' => $regionId,
            'when' => $when,
            'events' => $q->limit(200)->get()->map(fn (Event $e) => self::card($e)),
            'adultArea' => $adult,
        ];
    }
}
