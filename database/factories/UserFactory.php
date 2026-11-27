<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role' => 'participant',
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'cpf' => self::cpf(),
            'birth_date' => now()->subYears(25)->toDateString(),
            'phone' => '319'.fake()->numerify('########'),
            'status' => 'active',
            'terms_accepted_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /** CPF válido aleatório. */
    public static function cpf(): string
    {
        $n = array_map(fn () => random_int(0, 9), range(1, 9));
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += $n[$i] * (($t + 1) - $i);
            }
            $n[$t] = ((10 * $sum) % 11) % 10;
        }

        return implode('', $n);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    public function producer(): static
    {
        return $this->state(fn () => ['role' => 'producer']);
    }

    public function staffOf(\App\Models\User $producer): static
    {
        return $this->state(fn () => ['role' => 'staff', 'producer_id' => $producer->id, 'cpf' => null]);
    }

    /** Com a área +18 ativada (PIN 2580). */
    public function adult(): static
    {
        return $this->state(fn () => [
            'adult_access' => true,
            'adult_pin_hash' => Hash::make('2580'),
            'adult_since' => now(),
        ]);
    }
}
