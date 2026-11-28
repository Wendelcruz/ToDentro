<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Event;
use App\Models\Invite;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Eventos de demonstração para testar o site antes do painel do produtor.
 * Uso: php artisan db:seed --class=DemoSeeder --force
 * Idempotente: não duplica eventos se o produtor demo já tiver eventos.
 */
class DemoSeeder extends Seeder
{
    public const PRODUCER_EMAIL = 'produtora-demo@todentro.invalid';

    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $bh = City::where('name', 'Belo Horizonte')->firstOrFail();
        $regions = $bh->regions()->orderBy('sort')->pluck('id')->all();

        $producer = User::firstOrCreate(['email' => self::PRODUCER_EMAIL], [
            'role' => 'producer',
            'name' => 'Produtora Demonstração',
            'password' => Str::random(40),
            'city_id' => $bh->id,
            'status' => 'active',
            'terms_accepted_at' => now(),
            'email_verified_at' => now(),
        ]);

        if (! $producer->events()->exists()) {
            $sat = CarbonImmutable::now()->next(CarbonImmutable::SATURDAY);
            $events = [
                [
                    'title' => 'Samba de Sábado na Savassi', 'region' => 0, 'neighborhood' => 'Savassi',
                    'address' => 'Rua Pernambuco, 1000', 'start' => $sat->setTime(16, 0), 'hours' => 6, 'min_age' => 0,
                    'description' => "Roda de samba ao ar livre com feijoada e convidados.\nEvento de demonstração do Tô Dentro.",
                    'types' => [['Inteira', 4000, '#F5C451'], ['Meia-entrada', 2000, '#10B981']],
                ],
                [
                    'title' => 'Noite Eletrônica na Pampulha', 'region' => 1, 'neighborhood' => 'Pampulha',
                    'address' => 'Av. Otacílio Negrão de Lima, 5000', 'start' => $sat->setTime(23, 0), 'hours' => 7, 'min_age' => 18,
                    'description' => "Line-up com DJs locais até o amanhecer.\nEvento de demonstração do Tô Dentro.",
                    'types' => [['Pista', 6000, '#06B6D4'], ['VIP', 15000, '#F97316']],
                ],
                [
                    'title' => 'Teatro: Contos de Minas', 'region' => 0, 'neighborhood' => 'Centro',
                    'address' => 'Av. Afonso Pena, 1500', 'start' => $sat->addDays(6)->setTime(20, 0), 'hours' => 2, 'min_age' => 12,
                    'description' => "Espetáculo gratuito com histórias do interior mineiro.\nEvento de demonstração do Tô Dentro.",
                    'types' => [['Entrada gratuita', 0, '#A3A3A3']],
                ],
            ];
            foreach ($events as $e) {
                $this->event($producer, $bh, $regions[$e['region']] ?? null, $e, false);
            }

            $this->event($producer, $bh, $regions[0] ?? null, [
                'title' => 'Festa Privê de Lançamento', 'neighborhood' => 'Lourdes',
                'address' => 'Rua Exemplo Privê, 77', 'start' => $sat->setTime(22, 0), 'hours' => 6, 'min_age' => 18,
                'description' => "Festa exclusiva para convidados.\nEvento de demonstração do Tô Dentro.",
                'types' => [['casal', 12000], ['solteiro', 8000], ['solteira', 4000]],
            ], true);
        }

        $invite = Invite::where('created_by', $producer->id)->where('note', 'demo')->first()
            ?? Invite::generate($producer->id, 20, now()->addDays(30), 'demo');

        $this->command?->info('Convite +18 de demonstração: '.route('adult.invite', $invite->code));
    }

    /** @param array<string, mixed> $e */
    private function event(User $producer, City $city, ?int $regionId, array $e, bool $adult): void
    {
        $ev = Event::create([
            'producer_id' => $producer->id,
            'title' => $e['title'],
            'description' => $e['description'],
            'city_id' => $city->id,
            'region_id' => $regionId,
            'neighborhood' => $e['neighborhood'],
            'address' => $e['address'],
            'address_hidden' => $adult,
            'starts_at' => $e['start'],
            'ends_at' => $e['start']->addHours($e['hours']),
            'fee_payer' => 'buyer',
            'adult' => $adult,
            'min_age' => $e['min_age'],
            'status' => 'published',
        ]);
        foreach ($e['types'] as $i => $t) {
            $ev->ticketTypes()->create($adult
                ? ['kind' => $t[0], 'name' => '1º lote', 'price_cents' => $t[1], 'quantity' => 50, 'color' => null, 'active' => true, 'sort' => $i]
                : ['kind' => 'geral', 'name' => $t[0], 'price_cents' => $t[1], 'quantity' => 100, 'color' => $t[2], 'active' => true, 'sort' => $i]);
        }
    }
}
