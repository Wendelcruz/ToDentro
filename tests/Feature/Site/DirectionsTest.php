<?php

namespace Tests\Feature\Site;

use App\Models\City;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use App\Support\Geocoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DirectionsTest extends TestCase
{
    use RefreshDatabase;

    private City $bh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bh = City::create(['name' => 'Belo Horizonte', 'state' => 'MG']);
    }

    private function form(array $over = []): array
    {
        return $over + [
            'title' => 'Show no Mineirão', 'city_id' => $this->bh->id, 'address' => 'Av. Antônio Abrahão Caram, 1001',
            'neighborhood' => 'São José', 'starts_at' => '2027-06-10T20:00', 'ends_at' => '2027-06-11T02:00',
            'fee_payer' => 'buyer', 'min_age' => 0,
        ];
    }

    public function test_parse_coordinates_and_links(): void
    {
        $this->assertSame([-19.8658, -43.9711], Geocoder::parse('-19.8658, -43.9711'));
        $this->assertSame([-19.8658, -43.9711], Geocoder::parse('https://www.google.com/maps/@-19.8658,-43.9711,17z'));
        $this->assertSame([-19.8658, -43.9711], Geocoder::parse('https://maps.google.com/?q=-19.8658%2C-43.9711'));
        $this->assertNull(Geocoder::parse('48.8584, 2.2945')); // Paris: fora do Brasil
        $this->assertNull(Geocoder::parse('https://maps.app.goo.gl/abc123'));

        $this->assertSame('Avenida Brasil, 10', Geocoder::expand('Av. Brasil, 10'));
        $this->assertSame('Rua da Bahia 1148', Geocoder::expand('R. da Bahia 1148'));
        $this->assertSame('Avenida Antônio Abrahão Caram', Geocoder::streetOnly('Avenida Antônio Abrahão Caram, 1001 - Portão 7'));
        $this->assertSame('Rua 7 de Setembro', Geocoder::streetOnly('Rua 7 de Setembro 100'));
        $this->assertSame('Rua 7 de Setembro', Geocoder::streetOnly('Rua 7 de Setembro nº 100'));
    }

    public function test_falls_back_to_street_as_approximate_point(): void
    {
        config(['todentro.geocoding.enabled' => true]);
        Http::fake(function ($r) {
            // o número não existe no mapa; só a rua
            return Http::response(str_contains($r['q'], '1001') ? [] : [['lat' => '-19.8608', 'lon' => '-43.9581']]);
        });
        $this->actingAs(User::factory()->producer()->create())->post(route('producer.events.store'), $this->form())->assertSessionHasNoErrors();
        $ev = Event::firstWhere('title', 'Show no Mineirão');
        $this->assertSame('approx', $ev->geo_source);
        $this->assertSame(-19.8608, $ev->lat);
        // a busca usa o nome do estado, não a sigla, e expande "Av."
        Http::assertSent(fn ($r) => str_contains($r['q'], 'Avenida Antônio Abrahão Caram, 1001') && str_contains($r['q'], 'Minas Gerais'));
        Http::assertSent(fn ($r) => $r['q'] === 'Avenida Antônio Abrahão Caram, São José, Belo Horizonte, Minas Gerais');
    }

    public function test_address_is_located_on_save_and_links_use_it(): void
    {
        config(['todentro.geocoding.enabled' => true]);
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '-19.8658000', 'lon' => '-43.9711000']])]);
        $producer = User::factory()->producer()->create();

        $this->actingAs($producer)->post(route('producer.events.store'), $this->form())->assertSessionHasNoErrors();
        $ev = Event::firstWhere('title', 'Show no Mineirão');
        $this->assertSame(-19.8658, $ev->lat);
        $this->assertSame('auto', $ev->geo_source);
        Http::assertSent(fn ($r) => str_contains($r['q'], 'Belo Horizonte') && $r['countrycodes'] === 'br'
            && str_contains($r->header('User-Agent')[0], '/1.0'));

        $d = $ev->directions();
        $this->assertStringContainsString('dropoff[latitude]=-19.8658&dropoff[longitude]=-43.9711', $d['uber']);
        $this->assertStringContainsString('dropoff[nickname]=Show%20no%20Mineir', $d['uber']);
        // ponto automático: Maps e Waze vão pelo endereço (acham melhor o lugar com nome)
        $this->assertStringContainsString('destination='.rawurlencode('Av. Antônio Abrahão Caram, 1001, São José, Belo Horizonte - MG, Brasil'), $d['maps']);
        $this->assertStringStartsWith('https://waze.com/ul?q=', $d['waze']);
    }

    public function test_manual_point_wins_and_clearing_it_goes_back_to_address(): void
    {
        config(['todentro.geocoding.enabled' => true]);
        Http::fake(['*' => Http::response([['lat' => '-19.9000000', 'lon' => '-43.9000000']])]);
        $producer = User::factory()->producer()->create();
        $this->actingAs($producer)->post(route('producer.events.store'), $this->form(['location' => 'https://www.google.com/maps/@-19.8658,-43.9711,17z']));
        $ev = Event::firstWhere('title', 'Show no Mineirão');
        $this->assertSame('manual', $ev->geo_source);
        $this->assertSame(-19.8658, $ev->lat);
        Http::assertNothingSent();
        $this->assertStringStartsWith('https://waze.com/ul?ll=', $ev->directions()['waze']);

        $this->post(route('producer.events.update', $ev), $this->form(['location' => '']))->assertSessionHasNoErrors();
        $this->assertSame('auto', $ev->fresh()->geo_source);
        $this->assertSame(-19.9, $ev->fresh()->lat);

        $this->post(route('producer.events.update', $ev), $this->form(['location' => 'aqui perto']))->assertSessionHasErrors('location');
    }

    public function test_not_found_keeps_event_without_point(): void
    {
        config(['todentro.geocoding.enabled' => true]);
        Http::fake(['*' => Http::response([])]);
        $this->actingAs(User::factory()->producer()->create())->post(route('producer.events.store'), $this->form())->assertSessionHasNoErrors();
        $ev = Event::firstWhere('title', 'Show no Mineirão');
        $this->assertFalse($ev->hasPoint());
        // sem ponto o Uber abre com o endereço em texto
        $this->assertStringNotContainsString('dropoff[latitude]', $ev->directions()['uber']);
        $this->assertStringContainsString('dropoff[formatted_address]=', $ev->directions()['uber']);
    }

    public function test_adult_directions_only_after_purchase_and_without_event_name(): void
    {
        Notification::fake();
        $u = User::factory()->adult()->create();
        $ev = Event::factory()->adult()->create(['title' => 'Festa Secreta', 'city_id' => $this->bh->id, 'lat' => -19.9, 'lng' => -43.9, 'geo_source' => 'auto']);
        $type = TicketType::factory()->kind('solteiro')->create(['event_id' => $ev->id, 'price_cents' => 0]);

        // discrição: o nome do evento não vai para o app de corrida
        $this->assertStringNotContainsString('Festa', $ev->directions()['uber']);
        $this->assertStringContainsString('dropoff[nickname]=Destino', $ev->directions()['uber']);

        $this->actingAs($u)->withSession(['adult_until' => time() + 600]);
        $this->get(route('adult.event', $ev->ref()))->assertInertia(fn (Assert $p) => $p->where('event.directions', null));

        $this->post(route('orders.store', $ev), ['accept_terms' => true, 'ticket_type_id' => $type->id, 'holder_name' => 'Fulano de Tal']);
        $this->get(route('adult.event', $ev->ref()))->assertInertia(fn (Assert $p) => $p->where('event.directions.lat', -19.9));
    }

    public function test_general_event_page_shows_directions(): void
    {
        $ev = Event::factory()->create(['city_id' => $this->bh->id, 'lat' => -19.9, 'lng' => -43.9, 'geo_source' => 'auto']);
        TicketType::factory()->create(['event_id' => $ev->id]);

        $this->get(route('events.show', $ev->ref()))->assertInertia(fn (Assert $p) => $p
            ->where('event.directions.lat', -19.9)
            ->where('event.directions.uber', fn ($u) => str_starts_with($u, 'https://m.uber.com/ul/?action=setPickup&pickup=my_location')));
    }
}
