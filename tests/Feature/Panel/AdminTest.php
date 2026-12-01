<?php

namespace Tests\Feature\Panel;

use App\Models\City;
use App\Models\Event;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admin(): void
    {
        $this->actingAs(User::factory()->producer()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.users'))->assertOk();
        $this->get(route('admin.cities'))->assertOk();
        $this->get(route('admin.payouts'))->assertOk();
    }

    public function test_approve_producer_request_block_and_wallet(): void
    {
        $u = User::factory()->create(['producer_request' => true]);
        $this->actingAs($this->admin)->get(route('admin.users', ['filtro' => 'pedidos']))
            ->assertInertia(fn (Assert $p) => $p->has('users', 1));

        $this->patch(route('admin.users.update', $u), ['role' => 'producer']);
        $u->refresh();
        $this->assertSame('producer', $u->role);
        $this->assertFalse($u->producer_request);

        $this->patch(route('admin.users.update', $u), ['asaas_wallet_id' => 'wal_123']);
        $this->assertSame('wal_123', $u->fresh()->asaas_wallet_id);

        $this->patch(route('admin.users.update', $u), ['status' => 'blocked']);
        $this->assertSame('blocked', $u->fresh()->status);

        // não pode se alterar
        $this->patch(route('admin.users.update', $this->admin), ['status' => 'blocked'])->assertSessionHas('error');
        $this->assertSame('active', $this->admin->fresh()->status);
    }

    public function test_cities_and_regions(): void
    {
        $city = City::create(['name' => 'Contagem', 'state' => 'MG']);
        $this->assertSame('contagem', $city->slug);

        $this->actingAs($this->admin)->post(route('admin.cities.toggle', $city));
        $this->assertFalse($city->fresh()->active);
        $this->post(route('admin.cities.toggle', $city));
        $this->assertTrue($city->fresh()->active);

        // fuso: só os do Brasil
        $this->patch(route('admin.cities.update', $city), ['timezone' => 'America/Manaus']);
        $this->assertSame('America/Manaus', $city->fresh()->timezone);
        $this->patch(route('admin.cities.update', $city), ['timezone' => 'Europe/Lisbon'])->assertSessionHasErrors('timezone');

        // busca no admin
        $this->get(route('admin.cities', ['q' => 'contag']))->assertInertia(fn (Assert $p) => $p
            ->component('admin/Cities')->has('cities.data', 1)->where('cities.data.0.name', 'Contagem'));

        $this->post(route('admin.regions.store', $city), ['name' => 'Eldorado']);
        $region = $city->regions()->firstOrFail();
        Event::factory()->create(['city_id' => $city->id, 'region_id' => $region->id]);
        $this->delete(route('admin.regions.destroy', $region))->assertSessionHas('error');
        $this->assertNotNull($region->fresh());
    }

    public function test_mark_payout_paid_or_reject(): void
    {
        $ev = Event::factory()->create();
        $p1 = Payout::create(['event_id' => $ev->id, 'producer_id' => $ev->producer_id, 'amount_cents' => 1000, 'pix_key' => 'x', 'status' => 'requested']);
        $p2 = Payout::create(['event_id' => $ev->id, 'producer_id' => $ev->producer_id, 'amount_cents' => 500, 'pix_key' => 'x', 'status' => 'requested']);

        $this->actingAs($this->admin)->post(route('admin.payouts.update', $p1), ['action' => 'paid', 'note' => 'E2E123']);
        $this->post(route('admin.payouts.update', $p2), ['action' => 'reject', 'note' => 'dados errados']);
        $this->assertSame('paid', $p1->fresh()->status);
        $this->assertNotNull($p1->fresh()->paid_at);
        $this->assertSame('rejected', $p2->fresh()->status);

        $this->post(route('admin.payouts.update', $p1), ['action' => 'reject'])->assertStatus(422);
    }
}
