<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Payments\AsaasGateway;
use App\Payments\PaymentGateway;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['todentro.payments.gateway' => 'simulado']);
    }

    public function test_purchase_requires_terms_acceptance_and_records_it(): void
    {
        $buyer = User::factory()->create();
        $type = TicketType::factory()->create(['price_cents' => 0]);

        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['ticket_type_id' => $type->id])
            ->assertSessionHasErrors('accept_terms');
        $this->assertSame(0, Order::count());

        $this->post(route('orders.store', $type->event_id), ['ticket_type_id' => $type->id, 'accept_terms' => true])
            ->assertSessionHasNoErrors();
        $this->assertNotNull(Order::firstOrFail()->terms_accepted_at);
    }

    public function test_full_purchase_with_test_payment(): void
    {
        $buyer = User::factory()->create();
        $type = TicketType::factory()->create();

        $res = $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $order = Order::firstOrFail();
        $res->assertRedirect(route('payments.test', $order));
        $this->assertSame('pending', $order->status);

        $this->get(route('payments.test', $order))->assertOk()->assertInertia(fn (Assert $p) => $p->component('orders/TestPayment'));
        $this->post(route('payments.test.confirm', $order))->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $ticket = $order->tickets()->firstOrFail();

        $this->get(route('orders.show', $order))->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('order.status', 'paid')->has('order.tickets', 1)->where('refundable', true));
        $this->get(route('tickets.index'))->assertInertia(fn (Assert $p) => $p->has('orders', 1)->where('orders.0.refundable', true));
        $this->get(route('tickets.show', $ticket->code))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('ticket.holder_name', $buyer->name));

        // depois da compra o endereço exato aparece
        $this->get(route('events.show', $type->event->ref()))
            ->assertInertia(fn (Assert $p) => $p->where('hasTicket', true)->whereNot('event.address', null));
    }

    public function test_free_ticket_is_issued_immediately(): void
    {
        $buyer = User::factory()->create();
        $type = TicketType::factory()->create(['price_cents' => 0]);

        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id])
            ->assertRedirect(route('orders.show', Order::firstOrFail()));
        $this->assertSame('paid', Order::firstOrFail()->status);
    }

    public function test_ticket_type_must_belong_to_event(): void
    {
        $buyer = User::factory()->create();
        $ev = Event::factory()->create();
        $other = TicketType::factory()->create();

        $this->actingAs($buyer)->post(route('orders.store', $ev), ['accept_terms' => true, 'ticket_type_id' => $other->id])
            ->assertSessionHasErrors('ticket_type_id');
        $this->assertSame(0, Order::count());
    }

    public function test_sold_out_is_rejected(): void
    {
        $type = TicketType::factory()->create(['quantity' => 1, 'price_cents' => 0]);
        $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id])
            ->assertSessionHasErrors('ticket_type_id');
        $this->assertSame(1, Order::count());
    }

    public function test_other_users_cannot_see_order_or_ticket(): void
    {
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $order = Order::firstOrFail();
        $code = $order->tickets()->value('code');

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->get(route('orders.show', $order))->assertNotFound();
        $this->actingAs($intruder)->get(route('tickets.show', $code))->assertNotFound();
        $this->actingAs($intruder)->post(route('orders.cancel', $order))->assertNotFound();
    }

    public function test_buyer_can_cancel_within_refund_window(): void
    {
        $buyer = User::factory()->create();
        $type = TicketType::factory()->create();
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $order = Order::firstOrFail();
        $this->post(route('payments.test.confirm', $order));

        $this->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order));
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('cancelled', $order->tickets()->value('status'));
    }

    public function test_couple_ticket_requires_partner_and_issues_two_qr_codes(): void
    {
        $buyer = User::factory()->adult()->create();
        $ev = Event::factory()->adult()->create();
        $type = TicketType::factory()->kind('casal')->create(['event_id' => $ev->id, 'price_cents' => 0]);
        $this->actingAs($buyer)->withSession(['adult_until' => time() + 600]);

        $this->post(route('orders.store', $ev), ['accept_terms' => true, 'ticket_type_id' => $type->id])
            ->assertSessionHasErrors(['partner_name', 'partner_cpf', 'partner_adult']);

        $this->post(route('orders.store', $ev), [
            'accept_terms' => true,
            'ticket_type_id' => $type->id,
            'holder_name' => 'Maria Comprador',
            'partner_name' => 'João Pereira',
            'partner_cpf' => UserFactory::cpf(),
            'partner_adult' => true,
        ])->assertRedirect();
        $this->assertSame(2, Order::firstOrFail()->tickets()->count());
    }

    public function test_test_payment_page_is_404_outside_simulated_mode(): void
    {
        $buyer = User::factory()->create();
        $type = TicketType::factory()->create();
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $order = Order::firstOrFail();

        $this->app->instance(PaymentGateway::class, new AsaasGateway(['base_url' => 'x', 'api_key' => 'x', 'webhook_token' => 'x']));
        $this->get(route('payments.test', $order))->assertNotFound();
        $this->post(route('payments.test.confirm', $order))->assertNotFound();
    }
}
