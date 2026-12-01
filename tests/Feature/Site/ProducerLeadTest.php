<?php

namespace Tests\Feature\Site;

use App\Models\City;
use App\Models\ProducerLead;
use App\Models\User;
use App\Notifications\NewProducerLead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProducerLeadTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return $over + [
            'name' => 'Ana Produtora', 'email' => 'Ana@Exemplo.com', 'phone' => '(31) 99876-5432', 'instagram' => '@ana.eventos',
            'event_type' => 'festa', 'frequency' => 'mensal', 'message' => 'Faço festa todo mês', 'consent' => true,
        ];
    }

    public function test_landing_page_is_public_and_keeps_ad_source(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $city = City::create(['name' => 'Contagem', 'state' => 'MG']);

        $this->get('/para-produtores?utm_source=instagram&utm_campaign=lancamento')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Producers')->where('fee.percent', 10)->has('eventTypes'));

        $this->post(route('producers.lead'), $this->payload(['city_id' => $city->id]))->assertSessionHas('lead_sent', true);

        $lead = ProducerLead::firstOrFail();
        $this->assertSame('ana@exemplo.com', $lead->email);
        $this->assertSame('(31) 99876-5432', $lead->phone);
        $this->assertSame('ana.eventos', $lead->instagram);
        $this->assertSame('instagram', $lead->utm_source);
        $this->assertSame('lancamento', $lead->utm_campaign);
        $this->assertNotNull($lead->consent_at);
        Notification::assertSentTo($admin, NewProducerLead::class);

        // mesmo e-mail de novo: atualiza, não duplica nem avisa de novo
        $this->post(route('producers.lead'), $this->payload(['frequency' => 'semanal']));
        $this->assertSame(1, ProducerLead::count());
        $this->assertSame('semanal', $lead->fresh()->frequency);
        Notification::assertSentToTimes($admin, NewProducerLead::class, 1);
    }

    public function test_requires_consent_and_valid_fields_and_ignores_bots(): void
    {
        Notification::fake();
        $this->post(route('producers.lead'), $this->payload(['consent' => false, 'phone' => '123', 'event_type' => 'x']))
            ->assertSessionHasErrors(['consent', 'phone', 'event_type']);

        // campo escondido preenchido = robô: finge sucesso e não grava
        $this->post(route('producers.lead'), $this->payload(['website' => 'http://spam']))->assertSessionHas('lead_sent');
        $this->assertSame(0, ProducerLead::count());
    }

    public function test_admin_manages_and_exports_leads(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->producer()->create(['email' => 'ana@exemplo.com']);
        $lead = ProducerLead::create([
            'name' => 'Ana Produtora', 'email' => 'ana@exemplo.com', 'phone' => '(31) 99876-5432', 'event_type' => 'festa',
            'frequency' => 'mensal', 'consent_at' => now(),
        ]);

        $this->actingAs(User::factory()->producer()->create())->get(route('admin.leads'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.leads'))->assertInertia(fn (Assert $p) => $p
            ->component('admin/Leads')->has('leads.data', 1)
            ->where('leads.data.0.account', 'producer')
            ->where('leads.data.0.whatsapp', 'https://wa.me/5531998765432'));

        $this->patch(route('admin.leads.update', $lead), ['status' => 'contacted', 'notes' => 'Ligar sexta'])->assertSessionHas('success');
        $this->assertSame('contacted', $lead->fresh()->status);
        $this->assertSame('Ligar sexta', $lead->fresh()->notes);
        $this->get(route('admin.leads', ['status' => 'new']))->assertInertia(fn (Assert $p) => $p->has('leads.data', 0));

        $csv = $this->get(route('admin.leads.csv'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Ana Produtora";ana@exemplo.com', $csv);
        $this->assertStringContainsString('Em conversa', $csv);

        $this->delete(route('admin.leads.destroy', $lead));
        $this->assertSame(0, ProducerLead::count());
    }
}
