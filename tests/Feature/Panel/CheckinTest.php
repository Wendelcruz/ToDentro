<?php

namespace Tests\Feature\Panel;

use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CheckinTest extends TestCase
{
    use RefreshDatabase;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $buyer = User::factory()->create(['name' => 'Carlos Lima', 'cpf' => '52998224725']);
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $this->ticket = Order::firstOrFail()->tickets()->firstOrFail();
    }

    public function test_staff_of_the_producer_checks_in_once(): void
    {
        $staff = User::factory()->staffOf($this->ticket->event->producer)->create();
        $this->actingAs($staff);
        $this->get(route('checkin.index'))->assertOk();
        $this->get(route('checkin.show', $this->ticket->event_id))->assertOk();

        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => strtolower($this->ticket->code)])
            ->assertJson(['result' => 'ok', 'stats' => ['inside' => 1, 'total' => 1], 'ticket' => ['name' => 'Carlos Lima', 'cpf' => '***.982.247-**']]);

        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => $this->ticket->code])
            ->assertJson(['result' => 'warning']);
        $this->assertSame($staff->id, $this->ticket->fresh()->checked_in_by);
    }

    public function test_ticket_link_is_accepted_and_unknown_code_errors(): void
    {
        $this->actingAs($this->ticket->event->producer);
        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => 'https://todentro/ingresso/'.$this->ticket->code])
            ->assertJson(['result' => 'ok']);
        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => 'NAOEXISTE'])->assertJson(['result' => 'error']);
    }

    public function test_ticket_of_other_event_or_cancelled_is_rejected(): void
    {
        $other = TicketType::factory()->create(['event_id' => Event::factory()->create(['producer_id' => $this->ticket->event->producer_id])]);
        $this->actingAs($this->ticket->event->producer);
        $this->postJson(route('checkin.scan', $other->event_id), ['code' => $this->ticket->code])->assertJson(['result' => 'error']);

        $this->ticket->update(['status' => 'cancelled']);
        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => $this->ticket->code])->assertJson(['result' => 'error']);
    }

    public function test_staff_of_other_producer_and_participants_are_blocked(): void
    {
        $outsider = User::factory()->staffOf(User::factory()->producer()->create())->create();
        $this->actingAs($outsider)->get(route('checkin.show', $this->ticket->event_id))->assertNotFound();
        $this->postJson(route('checkin.scan', $this->ticket->event_id), ['code' => $this->ticket->code])->assertNotFound();

        $this->actingAs(User::factory()->create())->get(route('checkin.index'))->assertForbidden();
        $this->assertNull($this->ticket->fresh()->checked_in_at);
    }

    public function test_search_by_name_and_cpf(): void
    {
        $this->actingAs($this->ticket->event->producer);
        $this->getJson(route('checkin.search', [$this->ticket->event_id, 'q' => 'carl']))->assertJsonCount(1, 'results');
        $this->getJson(route('checkin.search', [$this->ticket->event_id, 'q' => '529982']))->assertJsonCount(1, 'results');
        $this->getJson(route('checkin.search', [$this->ticket->event_id, 'q' => 'zz']))->assertJsonCount(0, 'results');
    }
}
