<?php

namespace Tests\Feature\Domain;

use App\Models\Event;
use App\Models\Order;
use App\Models\Payout;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\OrderConfirmed;
use App\Payments\PaymentGateway;
use App\Services\AdultArea;
use App\Services\EventCash;
use App\Services\OrderService;
use App\Support\Br;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['todentro.fee.percent' => 10, 'todentro.fee.min_cents' => 250]);

        $this->app->instance(PaymentGateway::class, new class implements PaymentGateway
        {
            public array $refunded = [];

            public function name(): string
            {
                return 'fake';
            }

            public function createCharge(Order $order): array
            {
                return ['ref' => 'REF-'.$order->id, 'pay_url' => 'https://pay.test/'.$order->id, 'split' => false];
            }

            public function refund(Order $order): void
            {
                $this->refunded[] = $order->id;
            }
        });
        $this->orders = $this->app->make(OrderService::class);
    }

    public function test_fee_respects_minimum_and_payer(): void
    {
        $this->assertSame(250, OrderService::platformFee(1000));   // 10% = 100 < mínimo
        $this->assertSame(500, OrderService::platformFee(5000));
        $this->assertSame(0, OrderService::platformFee(0));

        $this->assertSame(['price' => 5000, 'fee' => 500, 'total' => 5500, 'producer' => 5000], OrderService::amounts(5000, 'buyer'));
        $this->assertSame(['price' => 5000, 'fee' => 500, 'total' => 5000, 'producer' => 4500], OrderService::amounts(5000, 'producer'));
    }

    public function test_create_order_charges_and_reserves_stock(): void
    {
        $type = TicketType::factory()->create(['quantity' => 1]);
        $buyer = User::factory()->create();

        $order = $this->orders->create($buyer, $type->event, $type);

        $this->assertSame('pending', $order->status);
        $this->assertSame('REF-'.$order->id, $order->gateway_ref);
        $this->assertSame(0, OrderService::available($type));

        $this->expectException(RuntimeException::class);
        $this->orders->create(User::factory()->create(), $type->event, $type);
    }

    public function test_expired_pending_order_releases_stock(): void
    {
        $type = TicketType::factory()->create(['quantity' => 1]);
        $order = $this->orders->create(User::factory()->create(), $type->event, $type);
        Order::whereKey($order->id)->update(['created_at' => now()->subMinutes(31)]);

        $this->assertSame(1, OrderService::available($type));
    }

    public function test_mark_paid_issues_tickets_once_and_notifies(): void
    {
        $type = TicketType::factory()->create();
        $buyer = User::factory()->create();
        $order = $this->orders->create($buyer, $type->event, $type);

        $this->orders->markPaid($order);
        $this->orders->markPaid($order); // idempotente

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertCount(1, $order->tickets);
        $this->assertSame($buyer->name, $order->tickets[0]->holder_name);
        $this->assertStringStartsWith('TD', $order->tickets[0]->code);
        Notification::assertSentToTimes($buyer, OrderConfirmed::class, 1);
    }

    public function test_casal_ticket_issues_two_qr_codes(): void
    {
        $event = Event::factory()->adult()->create();
        $type = TicketType::factory()->kind('casal')->create(['event_id' => $event->id]);
        $order = $this->orders->create(User::factory()->adult()->create(), $event, $type, 'Maria Silva', '52998224725');

        $this->orders->markPaid($order);

        $tickets = $order->tickets()->get();
        $this->assertCount(2, $tickets);
        $this->assertSame('Maria Silva', $tickets[1]->holder_name);
        $this->assertSame('#8B5CF6', $tickets[0]->color);
    }

    public function test_free_ticket_is_paid_immediately(): void
    {
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $order = $this->orders->create(User::factory()->create(), $type->event, $type);

        $this->assertSame('paid', $order->status);
        $this->assertNull($order->gateway_ref);
    }

    public function test_refund_window_three_days_and_never_on_event_day(): void
    {
        config(['todentro.refund_days' => 3]);
        $this->travelTo('2027-03-01 10:00:00'); // segunda
        $type = TicketType::factory()->create();
        $type->event->update(['starts_at' => '2027-03-10 22:00:00', 'ends_at' => '2027-03-11 04:00:00']);
        $order = $this->orders->create(User::factory()->create(), $type->event->refresh(), $type);
        $this->assertFalse($this->orders->refundable($order)); // pendente

        $this->orders->markPaid($order);
        $order->refresh();
        $this->assertTrue($this->orders->refundable($order));
        $this->assertSame('2027-03-04 10:00:00', OrderService::refundDeadline($order)->format('Y-m-d H:i:s'));

        $this->travelTo('2027-03-04 10:00:01'); // passou dos 3 dias
        $this->assertFalse($this->orders->refundable($order->refresh()));

        // comprou 2 dias antes do evento: o prazo acaba à 0h do dia do evento
        $this->travelTo('2027-03-08 15:00:00');
        $order->update(['paid_at' => now()]);
        $this->assertSame('2027-03-10 00:00:00', OrderService::refundDeadline($order->refresh())->format('Y-m-d H:i:s'));
        $this->assertTrue($this->orders->refundable($order));
        $this->travelTo('2027-03-10 08:00:00'); // dia do evento
        $this->assertFalse($this->orders->refundable($order->refresh()));

        // ingresso já usado nunca é reembolsável
        $this->travelTo('2027-03-08 16:00:00');
        $order->tickets()->update(['checked_in_at' => now()]);
        $this->assertFalse($this->orders->refundable($order->refresh()));
    }

    public function test_refund_cancels_tickets_and_calls_gateway(): void
    {
        $type = TicketType::factory()->create();
        $order = $this->orders->create(User::factory()->create(), $type->event, $type);
        $this->orders->markPaid($order);

        $this->orders->refund($order->refresh());

        $this->assertSame('refunded', $order->refresh()->status);
        $this->assertSame(['cancelled'], $order->tickets()->pluck('status')->unique()->values()->all());
        $this->assertSame([$order->id], $this->app->make(PaymentGateway::class)->refunded);
    }

    public function test_event_cash_releases_only_orders_out_of_refund_window(): void
    {
        config(['todentro.refund_days' => 3]);
        $this->travelTo('2027-03-01 10:00:00');
        $type = TicketType::factory()->create(['price_cents' => 10000]);
        $event = $type->event;
        $event->update(['starts_at' => '2027-03-20 22:00:00', 'ends_at' => '2027-03-21 04:00:00']);
        $event->refresh();
        $old = $this->orders->create(User::factory()->create(), $event, $type);
        $this->orders->markPaid($old);

        $this->travelTo('2027-03-05 10:00:00'); // o 1º pedido já saiu do prazo; o 2º está dentro
        $this->orders->markPaid($this->orders->create(User::factory()->create(), $event, $type));
        Payout::create(['event_id' => $event->id, 'producer_id' => $event->producer_id, 'amount_cents' => 4000, 'pix_key' => 'x', 'status' => 'requested']);

        $cash = EventCash::for($event);
        $this->assertSame(22000, $cash['gross']);
        $this->assertSame(2000, $cash['fees']);
        $this->assertSame(20000, $cash['held']);
        $this->assertSame(10000, $cash['pending']);
        $this->assertSame(6000, $cash['available']); // 10.000 livres − 4.000 já pedidos
        $this->assertSame('2027-03-08 10:00:00', date('Y-m-d H:i:s', strtotime($cash['next_release'])));

        // no dia do evento nada mais pode ser cancelado: tudo fica livre
        $this->travelTo('2027-03-20 09:00:00');
        $cash = EventCash::for($event);
        $this->assertSame(0, $cash['pending']);
        $this->assertSame(16000, $cash['available']);
    }

    public function test_pin_rules(): void
    {
        $this->assertTrue(AdultArea::validPin('2580'));
        $this->assertTrue(AdultArea::validPin('908172'));
        $this->assertFalse(AdultArea::validPin('1234'));
        $this->assertFalse(AdultArea::validPin('1111'));
        $this->assertFalse(AdultArea::validPin('123'));
        $this->assertFalse(AdultArea::validPin('abcd'));
    }

    public function test_cpf_and_money_helpers(): void
    {
        $this->assertTrue(Br::validCpf('529.982.247-25'));
        $this->assertFalse(Br::validCpf('111.111.111-11'));
        $this->assertFalse(Br::validCpf('529.982.247-24'));
        $this->assertSame('***.982.247-**', Br::maskCpf('52998224725'));
        $this->assertSame(123456, Br::parseMoney('1.234,56'));
        $this->assertSame(1050, Br::parseMoney('10.50'));
        $this->assertSame('R$ 1.234,56', Br::money(123456));
    }
}
