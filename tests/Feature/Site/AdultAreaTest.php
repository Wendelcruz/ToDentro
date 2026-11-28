<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\Invite;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdultAreaTest extends TestCase
{
    use RefreshDatabase;

    private function invite(int $maxUses = 1): Invite
    {
        return Invite::generate(User::factory()->producer()->create()->id, $maxUses, null, null);
    }

    public function test_invite_link_leads_guest_to_gate(): void
    {
        $inv = $this->invite();

        $this->get(route('adult.invite', strtolower($inv->code)))->assertRedirect(route('adult.gate'));
        $this->get(route('adult.gate'))->assertInertia(fn (Assert $p) => $p
            ->component('adult/Gate')->where('step', 'guest')->where('inviteValid', true));
    }

    public function test_activation_with_invite_and_pin(): void
    {
        $inv = $this->invite();
        $u = User::factory()->create();

        $this->actingAs($u)->get(route('adult.gate'))->assertInertia(fn (Assert $p) => $p->where('step', 'activate'));

        // PIN fraco é recusado
        $this->post(route('adult.activate'), ['code' => $inv->code, 'pin' => '1111', 'pin_confirmation' => '1111', 'confirm_adult' => true])
            ->assertSessionHasErrors('pin');

        $this->post(route('adult.activate'), ['code' => $inv->code, 'pin' => '2580', 'pin_confirmation' => '2580', 'confirm_adult' => true])
            ->assertRedirect(route('adult.index'));

        $u->refresh();
        $this->assertTrue($u->adult_access);
        $this->assertTrue(Hash::check('2580', $u->adult_pin_hash));
        $this->assertSame(1, $inv->fresh()->uses);
        $this->get(route('adult.index'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Home')->where('adultArea', true));
    }

    public function test_used_invite_cannot_be_reused(): void
    {
        $inv = $this->invite(1);
        $data = ['code' => $inv->code, 'pin' => '2580', 'pin_confirmation' => '2580', 'confirm_adult' => true];
        $this->actingAs(User::factory()->create())->post(route('adult.activate'), $data);

        $this->actingAs(User::factory()->create())->post(route('adult.activate'), $data)->assertSessionHasErrors('code');
    }

    public function test_pin_is_required_each_session_and_locks_after_many_errors(): void
    {
        $u = User::factory()->adult()->create();
        $this->actingAs($u);

        $this->get(route('adult.index'))->assertRedirect(route('adult.gate'));
        $this->get(route('adult.gate'))->assertInertia(fn (Assert $p) => $p->where('step', 'pin'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('adult.pin'), ['pin' => '0000'])->assertSessionHasErrors('pin');
        }
        // bloqueado mesmo com o PIN certo
        $this->post(route('adult.pin'), ['pin' => '2580'])->assertSessionHasErrors('pin');
        $this->get(route('adult.index'))->assertRedirect(route('adult.gate'));
    }

    public function test_correct_pin_opens_area_and_lock_closes_it(): void
    {
        $u = User::factory()->adult()->create();
        $this->actingAs($u)->post(route('adult.pin'), ['pin' => '2580'])->assertRedirect(route('adult.index'));
        $this->get(route('adult.index'))->assertOk();

        $this->post(route('adult.lock'))->assertRedirect(route('home'));
        $this->get(route('adult.index'))->assertRedirect(route('adult.gate'));
    }

    public function test_adult_event_requires_pin_and_owner_sees_without_it(): void
    {
        $ev = Event::factory()->adult()->create();
        $u = User::factory()->adult()->create();

        $this->actingAs($u)->get(route('adult.event', $ev->ref()))->assertRedirect(route('adult.gate'));
        $this->actingAs($ev->producer)->get(route('adult.event', $ev->ref()))->assertOk();
    }

    public function test_adult_event_address_only_after_purchase(): void
    {
        Notification::fake();
        $u = User::factory()->adult()->create();
        $ev = Event::factory()->adult()->create(['address' => 'Rua Discreta, 7']);
        $type = TicketType::factory()->kind('solteiro')->create(['event_id' => $ev->id, 'price_cents' => 0]);
        $this->actingAs($u)->withSession(['adult_until' => time() + 600]);

        $this->get(route('adult.event', $ev->ref()))->assertInertia(fn (Assert $p) => $p->where('event.address', null));

        $this->post(route('orders.store', $ev), ['accept_terms' => true, 'ticket_type_id' => $type->id, 'holder_name' => 'Fulano de Tal']);
        $this->get(route('adult.event', $ev->ref()))->assertInertia(fn (Assert $p) => $p->where('event.address', 'Rua Discreta, 7'));
    }

    public function test_adult_tickets_are_hidden_until_pin(): void
    {
        Notification::fake();
        $u = User::factory()->adult()->create();
        $type = TicketType::factory()->kind('solteiro')->create(['event_id' => Event::factory()->adult(), 'price_cents' => 0]);
        $this->actingAs($u)->withSession(['adult_until' => time() + 600])
            ->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id, 'holder_name' => 'Fulano de Tal']);
        $this->assertSame('paid', Order::firstOrFail()->status);

        $this->withSession(['adult_until' => 0])->get(route('tickets.index'))
            ->assertInertia(fn (Assert $p) => $p->has('orders', 0)->where('hiddenAdult', 1));
        $this->withSession(['adult_until' => time() + 600])->get(route('tickets.index'))
            ->assertInertia(fn (Assert $p) => $p->has('orders', 1)->where('hiddenAdult', 0));
    }

    public function test_change_pin_and_leave_area(): void
    {
        $u = User::factory()->adult()->create();
        $this->actingAs($u)->post(route('adult.change-pin'), ['password' => 'errada', 'pin' => '3691', 'pin_confirmation' => '3691'])
            ->assertSessionHasErrors('password');
        $this->post(route('adult.change-pin'), ['password' => 'password', 'pin' => '3691', 'pin_confirmation' => '3691'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('3691', $u->fresh()->adult_pin_hash));

        $this->post(route('adult.leave'));
        $this->assertFalse($u->fresh()->adult_access);
    }
}
