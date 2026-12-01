<?php

namespace Tests\Feature\Site;

use App\Models\City;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Support\BrTimezones;
use Database\Seeders\CitiesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NationalTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $name, string $uf): City
    {
        return City::create(['name' => $name, 'state' => $uf, 'timezone' => BrTimezones::for($uf, $name)]);
    }

    public function test_seeder_imports_all_municipalities_and_keeps_admin_changes(): void
    {
        $bh = City::create(['name' => 'Belo Horizonte', 'state' => 'MG']);
        $this->seed(CitiesSeeder::class);

        $this->assertGreaterThan(5500, City::count());
        $this->assertSame(3106200, $bh->fresh()->ibge_code);
        $this->assertSame(1, City::where('state', 'MG')->where('name', 'Belo Horizonte')->count());
        $this->assertSame('America/Rio_Branco', City::firstWhere('name', 'Rio Branco')->timezone);
        $this->assertSame('America/Noronha', City::firstWhere('name', 'Fernando de Noronha')->timezone);
        $this->assertSame('America/Eirunepe', City::where('state', 'AM')->firstWhere('name', 'Tabatinga')->timezone);
        $this->assertSame('America/Manaus', City::where('state', 'AM')->firstWhere('name', 'Manaus')->timezone);

        // rodar de novo (cada deploy) não desfaz o que o admin mudou
        $bh->update(['active' => false, 'timezone' => 'America/Manaus']);
        $this->seed(CitiesSeeder::class);
        $this->assertFalse($bh->fresh()->active);
        $this->assertSame('America/Manaus', $bh->fresh()->timezone);
    }

    public function test_city_search_ignores_accents_and_accepts_uf(): void
    {
        $this->city('São Paulo', 'SP');
        $this->city('São Paulo de Olivença', 'AM');
        $this->city('Belo Horizonte', 'MG');
        $this->city('Bom Jesus', 'PI');
        $this->city('Bom Jesus', 'RS');

        $this->getJson(route('cities.search', ['q' => 'sao paulo']))->assertOk()
            ->assertJsonCount(2)->assertJsonPath('0.name', 'São Paulo')->assertJsonPath('0.state', 'SP');
        $this->getJson(route('cities.search', ['q' => 'bom jesus rs']))->assertJsonCount(1)->assertJsonPath('0.state', 'RS');
        $this->getJson(route('cities.search', ['q' => 'Bom Jesus/PI']))->assertJsonCount(1)->assertJsonPath('0.state', 'PI');
        $this->getJson(route('cities.search', ['q' => 'horiz']))->assertJsonCount(1);
        $this->getJson(route('cities.search', ['q' => 'b']))->assertJsonCount(0);
    }

    public function test_home_is_national_and_city_page_filters(): void
    {
        $bh = $this->city('Belo Horizonte', 'MG');
        $manaus = $this->city('Manaus', 'AM');
        Event::factory()->create(['title' => 'Show BH', 'city_id' => $bh->id]);
        Event::factory()->create(['title' => 'Show Manaus', 'city_id' => $manaus->id]);
        $this->city('Itabira', 'MG'); // sem evento: não aparece no filtro

        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Home')->where('city', null)->has('events', 2)->has('places', 2)
            ->where('events.0.city', fn ($c) => in_array($c, ['Belo Horizonte/MG', 'Manaus/AM'], true)));

        $this->get('/?uf=AM')->assertInertia(fn (Assert $p) => $p->where('uf', 'AM')->has('events', 1)->where('events.0.title', 'Show Manaus'));

        $this->get('/mg/belo-horizonte')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('city.name', 'Belo Horizonte')->where('fixedCity', true)->has('events', 1)->where('events.0.title', 'Show BH'));
        $this->get('/MG/belo-horizonte')->assertOk();
        $this->get('/mg/nao-existe')->assertNotFound();
        $this->get('/xx/belo-horizonte')->assertNotFound();

        // quem tem cidade no cadastro vê a cidade dele primeiro, mas pode ver o Brasil todo
        $u = User::factory()->create(['city_id' => $manaus->id]);
        $this->actingAs($u)->get('/')->assertInertia(fn (Assert $p) => $p->where('city.id', $manaus->id)->has('events', 1));
        $this->get('/?cidade=todas')->assertInertia(fn (Assert $p) => $p->where('city', null)->has('events', 2));
    }

    public function test_sitemap_lists_cities_and_public_events_only(): void
    {
        $bh = $this->city('Belo Horizonte', 'MG');
        $pub = Event::factory()->create(['city_id' => $bh->id]);
        $adult = Event::factory()->adult()->create(['city_id' => $bh->id]);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringContainsString('/mg/belo-horizonte', $xml);
        $this->assertStringContainsString($pub->publicUrl(), $xml);
        $this->assertStringNotContainsString($adult->publicUrl(), $xml);
    }

    public function test_event_times_follow_city_timezone(): void
    {
        $manaus = $this->city('Manaus', 'AM'); // UTC-4
        $producer = User::factory()->producer()->create();

        $this->actingAs($producer)->post(route('producer.events.store'), [
            'title' => 'Boi Manaus', 'city_id' => $manaus->id, 'address' => 'Rua do Boi, 10',
            'starts_at' => '2027-06-10T22:00', 'ends_at' => '2027-06-11T04:00',
            'fee_payer' => 'buyer', 'min_age' => 0,
        ])->assertSessionHasNoErrors();

        $ev = Event::firstWhere('title', 'Boi Manaus');
        // 22h em Manaus = 23h em Brasília
        $this->assertSame('2027-06-10 23:00', $ev->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-06-10T22:00:00-04:00', $ev->localIso());

        // o formulário de edição mostra no horário local
        $this->get(route('producer.events.edit', $ev))->assertInertia(fn (Assert $p) => $p
            ->where('event.starts_at', '2027-06-10T22:00')->where('event.city.timezone', 'America/Manaus'));

        // desistência vale até 0h do dia do evento no horário local (01h de Brasília)
        $order = (new Order)->forceFill(['paid_at' => '2027-06-09 12:00:00'])->setRelation('event', $ev);
        $this->assertSame('2027-06-10 01:00', OrderService::refundDeadline($order)->format('Y-m-d H:i'));
    }
}
