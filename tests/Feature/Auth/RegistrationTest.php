<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Maria da Silva',
            'email' => 'Maria@Example.com',
            'cpf' => UserFactory::cpf(),
            'birth_date' => now()->subYears(30)->toDateString(),
            'phone' => '(31) 99999-8888',
            'password' => 'senha-forte-123',
            'password_confirmation' => 'senha-forte-123',
            'terms' => true,
        ], $over);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/cadastro')->assertOk();
    }

    public function test_new_users_can_register_with_cpf_birth_and_phone(): void
    {
        $cpf = UserFactory::cpf();
        $formatted = substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9);

        $response = $this->post('/cadastro', $this->payload(['cpf' => $formatted, 'want_producer' => true]));

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        $u = User::firstWhere('email', 'maria@example.com');
        $this->assertSame($cpf, $u->cpf);
        $this->assertSame('31999998888', $u->phone);
        $this->assertSame('participant', $u->role);
        $this->assertTrue($u->producer_request);
        $this->assertNotNull($u->terms_accepted_at);
    }

    public function test_minors_cannot_register(): void
    {
        $this->post('/cadastro', $this->payload(['birth_date' => now()->subYears(17)->toDateString()]))
            ->assertSessionHasErrors('birth_date');
        $this->assertGuest();
    }

    public function test_invalid_or_duplicate_cpf_is_rejected(): void
    {
        $this->post('/cadastro', $this->payload(['cpf' => '111.111.111-11']))->assertSessionHasErrors('cpf');

        $existing = User::factory()->create();
        $this->post('/cadastro', $this->payload(['cpf' => $existing->cpf]))->assertSessionHasErrors('cpf');
        $this->assertGuest();
    }

    public function test_full_name_and_terms_are_required(): void
    {
        $this->post('/cadastro', $this->payload(['name' => 'Maria', 'terms' => false]))
            ->assertSessionHasErrors(['name', 'terms']);
    }

    public function test_pending_invite_sends_new_user_to_adult_gate(): void
    {
        $this->withSession(['pending_invite' => 'ABC12345'])
            ->post('/cadastro', $this->payload())
            ->assertRedirect(route('adult.gate'));
    }
}
