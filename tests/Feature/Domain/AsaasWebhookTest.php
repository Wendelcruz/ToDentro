<?php

namespace Tests\Feature\Domain;

use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AsaasWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function pendingOrder(): Order
    {
        $type = TicketType::factory()->create();

        return Order::create([
            'user_id' => User::factory()->create()->id,
            'event_id' => $type->event_id,
            'ticket_type_id' => $type->id,
            'status' => 'pending',
            'price_cents' => 5000, 'fee_cents' => 500, 'total_cents' => 5500, 'producer_cents' => 5000,
            'gateway' => 'asaas',
            'gateway_ref' => 'pay_123',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['todentro.payments.asaas.webhook_token' => 'segredo']);
    }

    public function test_rejects_wrong_token(): void
    {
        $this->postJson('/webhook/asaas', ['event' => 'PAYMENT_RECEIVED'], ['asaas-access-token' => 'errado'])
            ->assertStatus(401);
    }

    public function test_confirms_payment_and_issues_ticket(): void
    {
        $order = $this->pendingOrder();

        $this->postJson('/webhook/asaas', ['event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_123']], ['asaas-access-token' => 'segredo'])
            ->assertOk();

        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(1, $order->tickets()->count());
        $this->assertDatabaseCount('webhook_logs', 1);
    }

    public function test_overdue_cancels_pending(): void
    {
        $order = $this->pendingOrder();

        $this->postJson('/webhook/asaas', ['event' => 'PAYMENT_OVERDUE', 'payment' => ['id' => 'pay_123']], ['asaas-access-token' => 'segredo'])
            ->assertOk();

        $this->assertSame('cancelled', $order->refresh()->status);
    }
}
