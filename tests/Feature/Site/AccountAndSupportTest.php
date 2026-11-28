<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\SupportThread;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountAndSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_page_masks_cpf(): void
    {
        $u = User::factory()->create(['cpf' => '52998224725']);

        $this->actingAs($u)->get(route('account.edit'))->assertInertia(fn (Assert $p) => $p
            ->component('account/Edit')->where('account.cpf', '***.982.247-**'));
    }

    public function test_update_profile_but_not_existing_cpf(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->patch(route('account.update'), ['name' => 'Novo Nome Silva', 'phone' => '(31) 98888-7777', 'want_producer' => true])
            ->assertSessionHasNoErrors();
        $u->refresh();
        $this->assertSame('Novo Nome Silva', $u->name);
        $this->assertSame('31988887777', $u->phone);
        $this->assertTrue($u->producer_request);

        $this->patch(route('account.update'), ['name' => 'Novo Nome Silva', 'phone' => '31988887777', 'cpf' => '52998224725'])
            ->assertSessionHasErrors('cpf');
    }

    public function test_change_password(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->put(route('account.password'), ['current_password' => 'errada', 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('account.password'), ['current_password' => 'password', 'password' => 'nova-senha-1', 'password_confirmation' => 'nova-senha-1'])
            ->assertSessionHasNoErrors();
    }

    public function test_delete_account_anonymizes_and_blocks_with_future_tickets(): void
    {
        Notification::fake();
        $u = User::factory()->create();
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $this->actingAs($u)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        $this->delete(route('account.destroy'), ['password' => 'password'])->assertSessionHas('error');
        $this->assertSame('active', $u->fresh()->status);

        $type->event->update(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->delete(route('account.destroy'), ['password' => 'password'])->assertRedirect(route('home'));

        $u->refresh();
        $this->assertSame('deleted', $u->status);
        $this->assertNull($u->cpf);
        $this->assertSame('Conta excluída', $u->orders()->first()->tickets()->value('holder_name'));
        $this->assertGuest();
    }

    public function test_support_thread_flow_and_privacy(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('support.store'), ['subject' => 'Dúvida', 'body' => 'Como funciona?'])->assertRedirect();
        $thread = SupportThread::firstOrFail();

        $this->post(route('support.reply', $thread), ['body' => 'Mais um detalhe'])->assertRedirect();
        $this->assertSame(2, $thread->messages()->count());

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('support.reply', $thread), ['body' => 'Resposta']);
        $this->assertSame('answered', $thread->fresh()->status);

        $this->actingAs(User::factory()->create())->get(route('support.show', $thread))->assertNotFound();
    }

    public function test_producer_sees_threads_about_own_events(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $this->post(route('support.store'), ['subject' => 'Sobre o evento', 'body' => 'Oi', 'event_id' => $type->event_id]);
        $thread = SupportThread::firstOrFail();
        $this->assertSame($type->event_id, $thread->event_id);

        $this->actingAs(Event::find($type->event_id)->producer)->get(route('support.show', $thread))->assertOk();
    }
}
