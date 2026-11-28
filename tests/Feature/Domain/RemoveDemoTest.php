<?php

namespace Tests\Feature\Domain;

use App\Models\Event;
use App\Models\Invite;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RemoveDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_removes_demo_and_test_events_but_keeps_real_data(): void
    {
        Notification::fake();
        $this->seed(DemoSeeder::class);
        $buyer = User::factory()->create();
        $demoType = TicketType::whereHas('event', fn ($q) => $q->where('title', 'like', 'Teatro%'))->firstOrFail();
        $this->actingAs($buyer)->post(route('orders.store', $demoType->event_id), ['accept_terms' => true, 'ticket_type_id' => $demoType->id]);

        $real = Event::factory()->create(['title' => 'Evento real']);
        $test = Event::factory()->create(['title' => 'Teste InfinitePay']);

        $this->artisan('todentro:remover-demo', ['--evento' => [$test->id], '--force' => true])->assertSuccessful();

        $this->assertSame(['Evento real'], Event::pluck('title')->all());
        $this->assertNull(User::firstWhere('email', DemoSeeder::PRODUCER_EMAIL));
        $this->assertSame(0, Invite::count());
        $this->assertSame(0, Order::count());
        $this->assertNotNull($buyer->fresh());
    }

    public function test_refuses_event_with_real_payment(): void
    {
        $type = TicketType::factory()->create();
        Order::create([
            'user_id' => User::factory()->create()->id, 'event_id' => $type->event_id, 'ticket_type_id' => $type->id, 'status' => 'refunded',
            'price_cents' => 100, 'fee_cents' => 0, 'total_cents' => 100, 'producer_cents' => 100, 'gateway' => 'infinitepay',
        ]);

        $this->artisan('todentro:remover-demo', ['--evento' => [$type->event_id], '--force' => true])->assertFailed();
        $this->assertNotNull($type->event->fresh());
    }
}
