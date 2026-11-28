<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\RefundCompleted;
use App\Payments\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InfinitePayTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://api.checkout.infinitepay.io';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config([
            'todentro.payments.gateway' => 'infinitepay',
            'todentro.payments.infinitepay' => ['base_url' => self::API, 'handle' => '$todentro', 'api_key' => null, 'webhook_token' => 'tok-secreto'],
        ]);
        $this->app->forgetInstance(PaymentGateway::class);
    }

    private function fakeApi(bool $paid = true, ?int $amount = null): void
    {
        Http::fake([
            self::API.'/links' => Http::response(['url' => 'https://checkout.infinitepay.io/todentro?lenc=abc'], 200),
            self::API.'/payment_check' => fn (HttpRequest $r) => Http::response([
                'success' => true, 'paid' => $paid, 'amount' => $amount ?? Order::first()?->total_cents, 'paid_amount' => 5600, 'installments' => 1, 'capture_method' => 'pix',
            ]),
        ]);
    }

    private function buy(TicketType $type, User $buyer): Order
    {
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        return Order::latest('id')->firstOrFail();
    }

    public function test_creates_checkout_link_with_amount_in_cents_and_redirects(): void
    {
        $this->fakeApi();
        $buyer = User::factory()->create(['phone' => '31988887777']);
        $type = TicketType::factory()->create(['price_cents' => 5000]);

        $res = $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $order = Order::firstOrFail();
        $res->assertRedirect('https://checkout.infinitepay.io/todentro?lenc=abc');
        $this->assertSame('pending', $order->status);
        $this->assertSame('TD-'.$order->id, $order->gateway_ref);

        Http::assertSent(function (HttpRequest $r) use ($order) {
            return $r->url() === self::API.'/links'
                && $r['handle'] === 'todentro'
                && $r['order_nsu'] === 'TD-'.$order->id
                && $r['items'][0]['price'] === 5500 // 50,00 + taxa, em centavos
                && $r['customer']['phone_number'] === '+5531988887777'
                && str_contains($r['webhook_url'], '/webhook/infinitepay/tok-secreto')
                && str_contains($r['redirect_url'], '/pedido/'.$order->id);
        });
    }

    public function test_texts_sent_to_infinitepay_have_no_accents(): void
    {
        $this->fakeApi();
        $buyer = User::factory()->create(['name' => 'José da Conceição']);
        $type = TicketType::factory()->create(['event_id' => Event::factory()->create(['title' => 'Forró na Praça'])]);
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        Http::assertSent(function (HttpRequest $r) {
            return $r->url() === self::API.'/links'
                && $r['customer']['name'] === 'Jose da Conceicao'
                && str_contains($r['items'][0]['description'], 'Forro na Praca')
                && ! preg_match('/[^\x20-\x7E]/', $r->body());
        });
    }

    public function test_prive_invoice_does_not_name_the_event(): void
    {
        $this->fakeApi();
        $type = TicketType::factory()->kind('solteiro')->create(['event_id' => Event::factory()->adult()->create(['title' => 'Festa Secreta'])]);
        $buyer = User::factory()->adult()->create();
        $this->actingAs($buyer)->withSession(['adult_until' => time() + 600])
            ->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id, 'holder_name' => 'Fulano de Tal']);

        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::API.'/links' && ! str_contains($r['items'][0]['description'], 'Secreta'));
    }

    public function test_webhook_confirms_with_payment_check_before_issuing_tickets(): void
    {
        $this->fakeApi();
        $order = $this->buy(TicketType::factory()->create(), User::factory()->create());
        $payload = ['order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 'txn-1', 'invoice_slug' => 'slug-1', 'amount' => $order->total_cents, 'receipt_url' => 'https://recibo.infinitepay.io/1'];

        $this->postJson('/webhook/infinitepay/errado', $payload)->assertUnauthorized();
        $this->assertSame('pending', $order->fresh()->status);

        $this->postJson('/webhook/infinitepay/tok-secreto', $payload)->assertOk();
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('txn-1', $order->gateway_txn);
        $this->assertSame('pix', $order->capture_method);
        $this->assertSame(1, $order->tickets()->count());
        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::API.'/payment_check' && $r['transaction_nsu'] === 'txn-1' && $r['slug'] === 'slug-1');

        // reenvio do mesmo aviso não duplica ingressos
        $this->postJson('/webhook/infinitepay/tok-secreto', $payload)->assertOk();
        $this->assertSame(1, $order->tickets()->count());
    }

    public function test_webhook_not_confirmed_or_wrong_amount_keeps_order_pending(): void
    {
        $order = $this->buy(tap(TicketType::factory()->create(), fn () => $this->fakeApi(paid: false)), User::factory()->create());
        $this->postJson('/webhook/infinitepay/tok-secreto', ['order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 't', 'invoice_slug' => 's'])->assertOk();
        $this->assertSame('pending', $order->fresh()->status);

        Http::fake([self::API.'/payment_check' => Http::response(['success' => true, 'paid' => true, 'amount' => 100])]);
        $this->postJson('/webhook/infinitepay/tok-secreto', ['order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 't', 'invoice_slug' => 's'])->assertOk();
        $this->assertSame('pending', $order->fresh()->status);

        // pedido que não é nosso: confirma o recebimento sem fazer nada
        $this->postJson('/webhook/infinitepay/tok-secreto', ['order_nsu' => 'outro-sistema-9', 'transaction_nsu' => 't', 'invoice_slug' => 's'])->assertOk();
    }

    public function test_return_from_checkout_confirms_payment(): void
    {
        $this->fakeApi();
        $buyer = User::factory()->create();
        $order = $this->buy(TicketType::factory()->create(), $buyer);

        $this->actingAs($buyer)->get(route('orders.show', [$order, 'order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 'txn-9', 'slug' => 'sl-9', 'capture_method' => 'credit_card']))
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_customer_refund_goes_to_manual_queue_and_admin_marks_done(): void
    {
        $this->fakeApi();
        $buyer = User::factory()->create();
        $order = $this->buy(TicketType::factory()->create(), $buyer);
        $this->postJson('/webhook/infinitepay/tok-secreto', ['order_nsu' => 'TD-'.$order->id, 'transaction_nsu' => 'txn-2', 'invoice_slug' => 'sl-2']);

        $this->actingAs($buyer)->post(route('orders.cancel', $order))->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'até 5 dias úteis'));
        $this->get(route('orders.show', $order))->assertInertia(fn (Assert $p) => $p->where('manualRefund.done_at', null)->where('manualRefund.days', 5));
        $order->refresh();
        $this->assertSame('refunded', $order->status);
        $this->assertNotNull($order->manual_refund_at);
        $this->assertSame('cancelled', $order->tickets()->value('status'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.refunds'))
            ->assertInertia(fn (Assert $p) => $p->component('admin/Refunds')->has('refunds', 1)->where('refunds.0.transaction', 'txn-2'));
        $this->post(route('admin.refunds.done', $order))->assertSessionHas('success');
        Notification::assertSentTo($buyer, RefundCompleted::class);
        $this->assertNotNull($order->fresh()->manual_refund_done_at);
        $this->post(route('admin.refunds.done', $order))->assertStatus(422);
    }
}
