<?php

namespace Tests\Feature\Panel;

use App\Models\City;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payout;
use App\Models\TicketType;
use App\Models\User;
use App\Notifications\EventAnnouncement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProducerTest extends TestCase
{
    use RefreshDatabase;

    private function eventPayload(array $over = []): array
    {
        $city = City::firstOrCreate(['name' => 'Belo Horizonte', 'state' => 'MG'], ['active' => true]);

        return array_merge([
            'title' => 'Festa Junina',
            'description' => 'Quadrilha e quentão',
            'city_id' => $city->id,
            'address' => 'Rua das Flores, 10',
            'neighborhood' => 'Centro',
            'links' => "https://instagram.com/festa\nnao-e-link\nhttps://site.com",
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(5)->addHours(5)->format('Y-m-d\TH:i'),
            'fee_payer' => 'buyer',
            'min_age' => 14,
            'adult' => false,
        ], $over);
    }

    public function test_only_producers_and_admins_access_panel(): void
    {
        $this->actingAs(User::factory()->create())->get(route('producer.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->producer()->create())->get(route('producer.dashboard'))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('producer.dashboard'))->assertOk();
    }

    public function test_create_event_with_cover_then_tickets_then_publish(): void
    {
        Storage::fake('public');
        $p = User::factory()->producer()->create();
        $this->actingAs($p);

        $this->post(route('producer.events.store'), $this->eventPayload(['cover' => UploadedFile::fake()->image('capa.jpg', 1200, 800)]))
            ->assertRedirect();
        $ev = Event::firstOrFail();
        $this->assertSame('draft', $ev->status);
        $this->assertSame("https://instagram.com/festa\nhttps://site.com", $ev->links);
        Storage::disk('public')->assertExists($ev->cover);

        // sem ingresso não publica
        $this->post(route('producer.events.status', $ev), ['status' => 'published']);
        $this->assertSame('draft', $ev->fresh()->status);

        $this->post(route('producer.ticket-types.store', $ev), ['name' => 'Inteira', 'price' => '40,00', 'quantity' => 100, 'color' => '#10B981'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4000, TicketType::firstOrFail()->price_cents);

        $this->post(route('producer.events.status', $ev), ['status' => 'published']);
        $this->assertSame('published', $ev->fresh()->status);

        $this->get(route('producer.events.show', $ev))->assertInertia(fn (Assert $page) => $page
            ->component('producer/EventManage')->has('types', 1));
    }

    public function test_adult_event_uses_fixed_kinds_and_area_locks_after_tickets(): void
    {
        $p = User::factory()->producer()->create();
        $this->actingAs($p)->post(route('producer.events.store'), $this->eventPayload(['adult' => true, 'min_age' => 0]));
        $ev = Event::firstOrFail();
        $this->assertTrue($ev->adult);
        $this->assertSame(18, $ev->min_age);

        $this->post(route('producer.ticket-types.store', $ev), ['kind' => 'invalido', 'price' => '10', 'quantity' => 10])->assertSessionHasErrors('kind');
        $this->post(route('producer.ticket-types.store', $ev), ['kind' => 'casal', 'price' => '120', 'quantity' => 10])->assertSessionHasNoErrors();
        $this->assertSame('1º lote', TicketType::firstOrFail()->name);

        // tenta virar evento geral depois de ter ingressos: continua +18
        $this->post(route('producer.events.update', $ev), $this->eventPayload(['adult' => false]));
        $this->assertTrue($ev->fresh()->adult);
    }

    public function test_cannot_manage_someone_elses_event(): void
    {
        $ev = Event::factory()->create();
        $other = User::factory()->producer()->create();
        $this->actingAs($other);

        $this->get(route('producer.events.show', $ev))->assertForbidden();
        $this->post(route('producer.events.update', $ev), $this->eventPayload())->assertForbidden();
        $this->post(route('producer.ticket-types.store', $ev), ['name' => 'X', 'price' => '1', 'quantity' => 1, 'color' => '#10B981'])->assertForbidden();
        $this->get(route('producer.events.csv', $ev))->assertForbidden();
    }

    public function test_price_locks_after_first_sale_and_quantity_cannot_go_below_sold(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 5000, 'quantity' => 10]);
        $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        $this->actingAs($type->event->producer);
        $this->post(route('producer.ticket-types.update', $type), ['name' => 'Inteira', 'price' => '10', 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post(route('producer.ticket-types.update', $type), ['name' => 'Inteira', 'price' => '10', 'quantity' => 20])->assertSessionHasNoErrors();
        $type->refresh();
        $this->assertSame(5000, $type->price_cents);
        $this->assertSame(20, $type->quantity);

        $this->post(route('producer.ticket-types.update', $type), ['toggle' => true]);
        $this->assertFalse($type->fresh()->active);
    }

    public function test_cancel_event_refunds_all_paid_orders(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create();
        foreach (range(1, 2) as $_) {
            $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
            $this->post(route('payments.test.confirm', Order::latest('id')->first()));
        }
        $this->actingAs($type->event->producer);

        $this->post(route('producer.events.status', $type->event), ['status' => 'cancelled', 'confirm' => 'errado']);
        $this->assertSame('published', $type->event->fresh()->status);

        $this->post(route('producer.events.status', $type->event), ['status' => 'cancelled', 'confirm' => 'CANCELAR']);
        $this->assertSame('cancelled', $type->event->fresh()->status);
        $this->assertSame(2, Order::where('status', 'refunded')->count());
        $this->assertSame(1, $type->event->announcements()->count());
    }

    public function test_announcement_emails_buyers_discreetly(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        $this->actingAs($type->event->producer)->post(route('producer.announcements.store', $type->event), ['body' => 'Portões abrem às 20h', 'email' => true]);
        Notification::assertSentTo($buyer, EventAnnouncement::class);
    }

    public function test_photos_upload_and_remove(): void
    {
        Storage::fake('public');
        $ev = Event::factory()->create();
        $this->actingAs($ev->producer)->post(route('producer.photos.store', $ev), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $ev->photos()->count());

        $photo = $ev->photos()->first();
        $this->delete(route('producer.photos.destroy', $photo));
        $this->assertSame(1, $ev->photos()->count());
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_csv_export(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 0]);
        $buyer = User::factory()->create(['name' => 'Ana Souza']);
        $this->actingAs($buyer)->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);

        $res = $this->actingAs($type->event->producer)->get(route('producer.events.csv', $type->event));
        $res->assertOk();
        $this->assertStringContainsString('Ana Souza', $res->streamedContent());
    }

    public function test_payout_anytime_only_for_orders_out_of_refund_window(): void
    {
        Notification::fake();
        $type = TicketType::factory()->create(['price_cents' => 10000]);
        $this->actingAs(User::factory()->create())->post(route('orders.store', $type->event_id), ['accept_terms' => true, 'ticket_type_id' => $type->id]);
        $this->post(route('payments.test.confirm', Order::firstOrFail()));
        $ev = $type->event;
        $this->actingAs($ev->producer);

        $this->post(route('producer.payouts.store', $ev))->assertRedirect(route('producer.finance'));
        $this->post(route('producer.finance.pix'), ['pix_key' => 'pix@produtor.com']);

        $this->post(route('producer.payouts.store', $ev))->assertSessionHas('error'); // pedido ainda no prazo de desistência
        $this->travelTo(now()->addDays(4)); // passou o prazo de desistência; o evento ainda não aconteceu

        $this->post(route('producer.payouts.store', $ev))->assertSessionHas('success');
        $this->post(route('producer.payouts.store', $ev))->assertSessionHas('error'); // saldo já pedido
        $this->assertSame(1, Payout::count());
        $this->assertSame(10000, Payout::first()->amount_cents);
    }

    public function test_invites_and_staff(): void
    {
        $p = User::factory()->producer()->create();
        $this->actingAs($p)->post(route('producer.invites.store'), ['max_uses' => 5, 'days' => 7, 'note' => 'grupo'])->assertSessionHas('success');
        $this->get(route('producer.invites'))->assertInertia(fn (Assert $page) => $page->has('invites', 1)->where('invites.0.max_uses', 5));

        $this->post(route('producer.staff.store'), ['name' => 'Porteiro', 'email' => 'porta@ex.com', 'password' => 'senha1234'])->assertSessionHas('success');
        $staff = User::firstWhere('email', 'porta@ex.com');
        $this->assertSame('staff', $staff->role);
        $this->assertSame($p->id, $staff->producer_id);

        $this->actingAs(User::factory()->producer()->create())->delete(route('producer.staff.destroy', $staff))->assertNotFound();
        $this->actingAs($p)->delete(route('producer.staff.destroy', $staff));
        $this->assertSame('blocked', $staff->fresh()->status);
    }

    public function test_login_redirects_by_role(): void
    {
        $p = User::factory()->producer()->create();
        $this->post('/entrar', ['email' => $p->email, 'password' => 'password'])->assertRedirect(route('producer.dashboard'));
    }

    public function test_prive_types_with_quantity_each_in_one_step(): void
    {
        $ev = Event::factory()->adult()->create();
        $this->actingAs($ev->producer);

        $this->post(route('producer.ticket-types.adult-set', $ev), ['types' => [
            'casal' => ['price' => '0', 'quantity' => 0], 'solteiro' => ['price' => '', 'quantity' => 0], 'solteira' => ['price' => '', 'quantity' => 0],
        ]])->assertSessionHasErrors('types');

        $this->post(route('producer.ticket-types.adult-set', $ev), ['lot' => 'Promocional', 'types' => [
            'casal' => ['price' => '150,00', 'quantity' => 40],
            'solteiro' => ['price' => '90', 'quantity' => 0], // não vende
            'solteira' => ['price' => '30,00', 'quantity' => 60],
        ]])->assertSessionHasNoErrors();

        $types = $ev->ticketTypes()->get()->keyBy('kind');
        $this->assertSame(['casal', 'solteira'], $types->keys()->sort()->values()->all());
        $this->assertSame(40, $types['casal']->quantity);
        $this->assertSame(15000, $types['casal']->price_cents);
        $this->assertSame(60, $types['solteira']->quantity);
        $this->assertSame('Promocional', $types['solteira']->name);

        // evento geral não usa este atalho
        $general = Event::factory()->create(['producer_id' => $ev->producer_id]);
        $this->post(route('producer.ticket-types.adult-set', $general), ['types' => []])->assertStatus(422);
    }
}
