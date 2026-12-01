<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Acha o ponto no mapa do endereço do evento (OpenStreetMap/Nominatim, gratuito, sem chave).
 * Nunca derruba o salvamento do evento: se não achar, o evento fica sem ponto
 * e os links de rota usam o endereço em texto.
 */
final class Geocoder
{
    /** Limites do Brasil (com folga): descarta coordenadas coladas por engano. */
    public static function inBrazil(float $lat, float $lng): bool
    {
        return $lat >= -34.0 && $lat <= 5.5 && $lng >= -74.5 && $lng <= -28.5;
    }

    /**
     * Lê "lat, lng" ou um link do Google Maps / Waze / OpenStreetMap que tenha as coordenadas.
     *
     * @return array{0: float, 1: float}|null
     */
    public static function parse(string $text): ?array
    {
        if (! preg_match('/(-?\d{1,2}\.\d{3,})\s*(?:,|%2C)\s*(-?\d{1,3}\.\d{3,})/i', $text, $m)) {
            return null;
        }
        [$lat, $lng] = [(float) $m[1], (float) $m[2]];

        return self::inBrazil($lat, $lng) ? [round($lat, 7), round($lng, 7)] : null;
    }

    /** Preenche lat/lng a partir do endereço (sem mexer em ponto marcado à mão). */
    public static function locate(Event $event): bool
    {
        if ($event->geo_source === 'manual' || ! config('todentro.geocoding.enabled')) {
            return false;
        }
        $event->loadMissing('city:id,name,state,timezone');
        $city = $event->city?->name;
        // o Nominatim se perde com a sigla do estado ("MG"); com o nome completo acha
        $state = self::STATE_NAMES[$event->city?->state ?? ''] ?? null;
        $address = self::expand((string) $event->address);
        $street = self::streetOnly($address);

        // 1º endereço com número; se o número não estiver no mapa, a rua (ponto aproximado)
        $attempts = [
            [self::join([$address, $event->neighborhood, $city, $state]), 'auto'],
            [self::join([$address, $city, $state]), 'auto'],
            [self::join([$street, $event->neighborhood, $city, $state]), 'approx'],
            [self::join([$street, $city, $state]), 'approx'],
        ];

        $point = null;
        $source = null;
        $tried = [];
        foreach ($attempts as [$q, $kind]) {
            if ($q === '' || isset($tried[$q])) {
                continue;
            }
            $tried[$q] = true;
            if ($point = self::search($q)) {
                $source = $kind;
                break;
            }
        }

        $event->forceFill([
            'lat' => $point[0] ?? null,
            'lng' => $point[1] ?? null,
            'geo_source' => $source,
        ])->saveQuietly();

        return $point !== null;
    }

    public const STATE_NAMES = [
        'AC' => 'Acre', 'AL' => 'Alagoas', 'AM' => 'Amazonas', 'AP' => 'Amapá', 'BA' => 'Bahia', 'CE' => 'Ceará',
        'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás', 'MA' => 'Maranhão', 'MG' => 'Minas Gerais',
        'MS' => 'Mato Grosso do Sul', 'MT' => 'Mato Grosso', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PE' => 'Pernambuco',
        'PI' => 'Piauí', 'PR' => 'Paraná', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RO' => 'Rondônia',
        'RR' => 'Roraima', 'RS' => 'Rio Grande do Sul', 'SC' => 'Santa Catarina', 'SE' => 'Sergipe', 'SP' => 'São Paulo',
        'TO' => 'Tocantins',
    ];

    /** "Av. Brasil, 10" → "Avenida Brasil, 10" (o mapa não entende as abreviações). */
    public static function expand(string $address): string
    {
        $map = [
            'av' => 'Avenida', 'avda' => 'Avenida', 'r' => 'Rua', 'al' => 'Alameda', 'pç' => 'Praça', 'pça' => 'Praça',
            'pca' => 'Praça', 'rod' => 'Rodovia', 'est' => 'Estrada', 'tv' => 'Travessa', 'trav' => 'Travessa',
        ];
        $address = trim(preg_replace('/\s+/', ' ', $address));

        return preg_replace_callback('/^(av|avda|r|al|pç|pça|pca|rod|est|tv|trav)\.?\s+/iu', fn ($m) => $map[mb_strtolower($m[1])].' ', $address);
    }

    /** Só o logradouro, sem número/complemento: "Avenida X, 1001 - loja 2" → "Avenida X". */
    public static function streetOnly(string $address): string
    {
        // corta no primeiro "," ou " - "; depois tira só um número no fim ("Rua 7 de Setembro 100" → "Rua 7 de Setembro")
        $street = preg_split('/\s*(,|\s-\s)/u', $address)[0] ?? '';

        return trim(preg_replace('/\s+(n[º°o]\.?\s*)?\d+[a-z]?$/iu', '', trim($street)));
    }

    /** @return array{0: float, 1: float}|null */
    private static function search(string $q): ?array
    {
        return Cache::remember('geo:'.md5(Str::lower($q)), now()->addDays(30), function () use ($q) {
            try {
                // política do Nominatim: no máximo 1 consulta por segundo
                Cache::lock('geo:rate', 5)->block(5, function () {
                    $last = (float) Cache::get('geo:last', 0);
                    $wait = 1.05 - (microtime(true) - $last);
                    if ($wait > 0) {
                        usleep((int) ($wait * 1_000_000));
                    }
                    Cache::put('geo:last', microtime(true), 60);
                });

                $r = Http::timeout(6)
                    ->withHeaders([
                        'User-Agent' => config('todentro.geocoding.user_agent')
                            ?: Str::ascii(config('app.name')).'/1.0 (+'.config('app.url').')',
                        'Accept-Language' => 'pt-BR',
                    ])
                    ->get(config('todentro.geocoding.url'), [
                        'q' => $q, 'format' => 'jsonv2', 'countrycodes' => 'br', 'limit' => 1,
                    ]);
                $hit = $r->successful() ? ($r->json()[0] ?? null) : null;
                if (! $hit || ! isset($hit['lat'], $hit['lon'])) {
                    return null;
                }
                [$lat, $lng] = [(float) $hit['lat'], (float) $hit['lon']];

                return self::inBrazil($lat, $lng) ? [round($lat, 7), round($lng, 7)] : null;
            } catch (Throwable $e) {
                Log::warning('Geocodificação falhou', ['error' => $e->getMessage()]);

                return null;
            }
        });
    }

    /** @param list<?string> $parts */
    private static function join(array $parts): string
    {
        $parts = array_map(fn ($p) => trim((string) $p), $parts);
        $parts = array_filter($parts, fn ($p) => $p !== '');
        // bairro repetido dentro do endereço não ajuda a busca
        $out = [];
        foreach ($parts as $p) {
            if (! collect($out)->contains(fn ($o) => Str::contains(Str::lower($o), Str::lower($p)))) {
                $out[] = $p;
            }
        }

        return implode(', ', $out);
    }
}
