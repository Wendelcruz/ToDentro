<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Support\Geocoder;
use Illuminate\Console\Command;

/** Acha o ponto no mapa dos eventos futuros sem coordenadas (o Geocoder respeita 1 consulta/s). */
class LocateEvents extends Command
{
    protected $signature = 'todentro:localizar-eventos {--limite=50}';

    protected $description = 'Preenche o ponto no mapa (lat/lng) dos eventos futuros que ainda não têm';

    public function handle(): int
    {
        $events = Event::query()
            ->whereNull('lat')
            ->where(fn ($q) => $q->whereNull('geo_source')->orWhere('geo_source', '!=', 'manual'))
            ->whereIn('status', ['draft', 'published'])
            ->where('ends_at', '>', now())
            ->with('city:id,name,state,timezone')
            ->limit((int) $this->option('limite'))
            ->get();

        $found = 0;
        foreach ($events as $e) {
            $ok = Geocoder::locate($e);
            $found += (int) $ok;
            $this->line(($ok ? '✓ ' : '✗ ').$e->id.' '.$e->title);
        }
        $this->info("{$found} de {$events->count()} eventos localizados.");

        return self::SUCCESS;
    }
}
