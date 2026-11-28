<?php

namespace Tests\Feature\Site;

use App\Models\Event;
use App\Models\Invite;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrelaunchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['todentro.prelaunch' => true, 'todentro.preview_token' => 'segredo-123']);
    }

    public function test_public_sees_only_coming_soon(): void
    {
        $ev = Event::factory()->create();

        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p->component('ComingSoon'));
        $this->get('/entrar')->assertNotFound();
        $this->get('/cadastro')->assertNotFound();
        $this->get(route('events.show', $ev->ref()))->assertNotFound();
        $this->post('/cadastro', [])->assertNotFound();
        // rotas protegidas também dão 404 (e não redirecionam para o login)
        foreach (['/meus-ingressos', '/produtor', '/portaria', '/admin'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_wrong_or_missing_token_does_not_open_preview(): void
    {
        $this->get('/previa/errado')->assertNotFound();
        $this->get('/entrar')->assertNotFound();

        config(['todentro.preview_token' => '']);
        $this->get('/previa/')->assertNotFound();
    }

    public function test_preview_link_opens_the_site_for_this_session(): void
    {
        $this->get('/previa/segredo-123')->assertRedirect('/');

        $this->get('/')->assertInertia(fn (Assert $p) => $p->component('Home'));
        $this->get('/entrar')->assertOk();
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, Event::count());
        $this->assertSame(1, Event::where('adult', true)->count());
        $this->assertSame(1, Invite::count());
    }

    public function test_webhook_still_reachable(): void
    {
        $this->postJson('/webhook/asaas', [])->assertStatus(401);
    }
}
