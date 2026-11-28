<?php

namespace Tests\Feature\Panel;

use App\Models\FeeInvoice;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\FeeInvoiceIssued;
use App\Payments\PaymentGateway;
use App\Services\EventCash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DirectPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.checkout.infinitepay.io';

    private User $producer;

    private TicketType $type;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config([
            'todentro.refund_days' => 3,
            'todentro.fee_invoice_due_days' => 3,
            'todentro.payments.gateway' => 'infinitepay',
            'todentro.payments.infinitepay' => ['base_url' => self::API, 'handle' => 'todentro', 'api_key' => 'inchk_plataforma', 'webhook_token' => 'tok'],
        ]);
        $this->app->forgetInstance(PaymentGateway::class);
        Http::fake([
            self::API.'/links' => Http::response(['url' => 'https://checkout.infinitepay.io/x']),
            self::API.'/payment_check' => fn (HttpRequest $r) => Http::response([
                'success' => true, 'paid' => true, 'capture_method' => 'pix',
                'amount' => str_starts_with($r['order_nsu'], 'FAT-')
                    ? FeeInvoice::find((int) substr($r['order_nsu'], 4))->amount_cents
                    : Order::find((int) substr($r['order_nsu'], 3))->total_cents,
            ]),
        ]);
        $this->travelTo('2027-03-01 10:00:00'); // segunda
        $this->producer = User::factory()->producer()->create(['infinitepay_handle' => 'produtorax', 'direct_payments' => true]);
        $this->type = TicketType::factory()->create(['price_cents' => 10000]);
        $this->type->event->update(['producer_id' => $this->producer->id, 'starts_at' => '2027-03-20 22:00:00', 'ends_at' => '2027-03-21 04:00:00']);
    }

    private function buyAndPay(): Order
    {
        $this->actingAs(User::factory()->create())->post(route('orders.store', $this->type->event_id), ['accept_terms' => true, 'ticket_type_id' => $this->type->id]);
        $order = Order::latest('id')->firstOrFail();
        $this->postJson('/webhook/infinitepay/tok', ['order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 'tx'.$order->id, 'invoice_slug' => 's'.$order->id]);

        return $order->refresh();
    }

    public function test_producer_handle_needs_admin_approval(): void
    {
        $p = User::factory()->producer()->create();
        $this->actingAs($p)->post(route('producer.finance.handle'), ['infinitepay_handle' => '$Minha.Produtora']);
        $this->assertSame('Minha.Produtora', $p->fresh()->infinitepay_handle);
        $this->assertFalse($p->fresh()->receivesDirect());

        $this->actingAs(User::factory()->admin()->create())->patch(route('admin.users.update', $p), ['direct_payments' => true]);
        $this->assertTrue($p->fresh()->receivesDirect());

        // trocar a conta exige nova aprovação
        $this->actingAs($p->fresh())->post(route('producer.finance.handle'), ['infinitepay_handle' => 'outra']);
        $this->assertFalse($p->fresh()->receivesDirect());
    }

    public function test_sale_goes_to_producer_account_without_platform_key(): void
    {
        $order = $this->buyAndPay();

        $this->assertSame('producer', $order->receiver);
        $this->assertSame('paid', $order->status);
        $this->assertTrue($order->split);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::API.'/links' && $r['handle'] === 'produtorax' && ! $r->hasHeader('X-Api-Key') && ! isset($r['options']));
        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::API.'/payment_check' && $r['handle'] === 'produtorax');

        // o dinheiro está com o produtor: nada a sacar no caixa do Tô Dentro
        $this->assertSame(0, EventCash::for($order->event)['available']);
    }

    public function test_refund_of_direct_sale_is_done_by_producer(): void
    {
        $order = $this->buyAndPay();
        $this->actingAs($order->user)->post(route('orders.cancel', $order));
        $this->assertNotNull($order->fresh()->manual_refund_at);

        $this->actingAs($this->producer)->get(route('producer.fees'))
            ->assertInertia(fn (Assert $p) => $p->component('producer/Fees')->has('refunds', 1));
        $this->post(route('producer.refunds.done', $order))->assertSessionHas('success');
        $this->assertNotNull($order->fresh()->manual_refund_done_at);

        $this->actingAs(User::factory()->producer()->create())->post(route('producer.refunds.done', $order))->assertNotFound();
    }

    public function test_weekly_invoice_only_charges_orders_out_of_refund_window(): void
    {
        $old = $this->buyAndPay(); // segunda 01/03
        $this->travelTo('2027-03-05 10:00:00');
        $recent = $this->buyAndPay(); // sexta 05/03, ainda no prazo na segunda 08/03 10h? (até 08/03 10h)

        $this->travelTo('2027-03-08 08:00:00');
        $this->artisan('todentro:faturar-taxas')->assertSuccessful();

        $inv = FeeInvoice::firstOrFail();
        $this->assertSame(1000, $inv->amount_cents); // 10% de R$ 100 só do pedido antigo
        $this->assertSame($inv->id, $old->fresh()->fee_invoice_id);
        $this->assertNull($recent->fresh()->fee_invoice_id);
        $this->assertSame('https://checkout.infinitepay.io/x', $inv->pay_url);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::API.'/links' && $r['handle'] === 'todentro' && $r['order_nsu'] === 'FAT-'.$inv->id && $r->hasHeader('X-Api-Key'));
        Notification::assertSentTo($this->producer, FeeInvoiceIssued::class);

        // rodar de novo não fatura o mesmo pedido duas vezes
        $this->artisan('todentro:faturar-taxas');
        $this->assertSame(1, FeeInvoice::count());
    }

    public function test_overdue_invoice_pauses_sales_until_paid(): void
    {
        $this->buyAndPay();
        $this->travelTo('2027-03-08 08:00:00');
        $this->artisan('todentro:faturar-taxas');
        $inv = FeeInvoice::firstOrFail();

        $this->travelTo('2027-03-12 09:00:00'); // venceu dia 11
        $this->assertTrue($inv->fresh()->isOverdue());
        $this->actingAs(User::factory()->create())->get(route('events.show', $this->type->event->ref()))
            ->assertInertia(fn (Assert $p) => $p->where('salesPaused', true)->where('canBuy', false));
        $this->post(route('orders.store', $this->type->event_id), ['accept_terms' => true, 'ticket_type_id' => $this->type->id])
            ->assertSessionHasErrors('ticket_type_id');

        // produtor paga: o webhook confirma e as vendas voltam
        $this->postJson('/webhook/infinitepay/tok', ['order_nsu' => 'FAT-'.$inv->id, 'transaction_nsu' => 'tf', 'invoice_slug' => 'sf'])->assertOk();
        $this->assertSame('paid', $inv->fresh()->status);
        $this->get(route('events.show', $this->type->event->ref()))->assertInertia(fn (Assert $p) => $p->where('salesPaused', false));
    }

    public function test_admin_can_mark_paid_or_cancel_invoice(): void
    {
        $this->buyAndPay();
        $this->travelTo('2027-03-08 08:00:00');
        $this->artisan('todentro:faturar-taxas');
        $inv = FeeInvoice::firstOrFail();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.fees'))->assertInertia(fn (Assert $p) => $p->component('admin/Fees')->has('invoices', 1));
        $this->post(route('admin.fees.update', $inv), ['action' => 'cancel', 'note' => 'teste']);
        $this->assertSame('cancelled', $inv->fresh()->status);
        $this->assertSame(0, Order::whereNotNull('fee_invoice_id')->count()); // volta para a próxima fatura
    }
}
