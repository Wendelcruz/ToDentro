<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_only_published_general_events(): void
    {
        $visible = Event::factory()->create(['title' => 'Show na Savassi']);
        TicketType::factory()->create(['event_id' => $visible->id, 'price_cents' => 3000]);
        Event::factory()->adult()->create(['title' => 'Festa privada']);
        Event::factory()->draft()->create(['title' => 'Rascunho']);
        Event::factory()->create(['title' => 'Já passou', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Home')
            ->where('adultArea', false)
            ->has('events', 1)
            ->where('events.0.title', 'Show na Savassi')
            ->where('events.0.min_price', 3000));
    }

    public function test_weekend_filter(): void
    {
        // datas fixas: o teste não pode depender do dia em que roda
        // todos terminam depois do domingo 09h para continuarem na lista em qualquer um dos "agora"
        $mk = fn (string $title, string $start) => Event::factory()->create([
            'title' => $title, 'starts_at' => $start, 'ends_at' => '2027-03-09 23:00:00',
        ]);
        $mk('Quinta', '2027-03-04 22:00:00');
        $mk('Sexta', '2027-03-05 22:00:00');
        $mk('Domingo', '2027-03-07 18:00:00');
        $mk('Segunda', '2027-03-08 20:00:00');

        foreach (['2027-03-03 12:00:00' /* quarta */, '2027-03-06 10:00:00' /* sábado */, '2027-03-07 09:00:00' /* domingo */] as $now) {
            $this->travelTo($now);
            $this->get('/?quando=fds')->assertInertia(fn (Assert $p) => $p
                ->has('events', 2)->where('events.0.title', 'Sexta')->where('events.1.title', 'Domingo'));
        }
    }

    public function test_general_event_shows_address_before_purchase(): void
    {
        $ev = Event::factory()->create(['address' => 'Rua Aberta, 10', 'address_hidden' => true]);
        TicketType::factory()->create(['event_id' => $ev->id]);

        $this->get(route('events.show', $ev->ref()))->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('events/Show')
            ->where('event.address', 'Rua Aberta, 10')
            ->where('canBuy', true)
            ->has('types', 1)
            ->where('types.0.total', 5500)); // 50,00 + taxa de 10%
    }

    public function test_adult_event_is_404_on_general_route_and_draft_is_404_for_public(): void
    {
        $adult = Event::factory()->adult()->create();
        $draft = Event::factory()->draft()->create();

        $this->get(route('events.show', $adult->ref()))->assertNotFound();
        $this->get(route('events.show', $draft->ref()))->assertNotFound();
    }

    public function test_guest_visiting_event_returns_there_after_login(): void
    {
        $ev = Event::factory()->create();
        $this->get(route('events.show', $ev->ref()));
        $user = User::factory()->create();

        $this->post('/entrar', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($ev->publicUrl());
    }

    public function test_branded_error_pages(): void
    {
        $this->get('/nao-existe')->assertNotFound()->assertInertia(fn (Assert $p) => $p->component('Error')->where('status', 404));
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()
            ->assertInertia(fn (Assert $p) => $p->component('Error')->where('status', 403));
        $this->getJson('/nao-existe')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_legal_pages(): void
    {
        $this->get('/termos')->assertOk();
        $this->get('/privacidade')->assertOk();
    }

    public function test_participant_pages_require_login(): void
    {
        foreach (['/meus-ingressos', '/conta', '/suporte', '/privado'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
