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
        $friday = now()->startOfWeek()->addDays(4)->setTime(22, 0);
        if ($friday->copy()->addDays(2)->endOfDay()->isPast()) {
            $this->markTestSkipped('fim de semana já passou');
        }
        Event::factory()->create(['title' => 'No fds', 'starts_at' => $friday->copy()->addDay(), 'ends_at' => $friday->copy()->addDay()->addHours(5)]);
        Event::factory()->create(['title' => 'Daqui a um mês', 'starts_at' => now()->addMonth(), 'ends_at' => now()->addMonth()->addHours(5)]);

        $this->get('/?quando=fds')->assertInertia(fn (Assert $p) => $p->has('events', 1)->where('events.0.title', 'No fds'));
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
