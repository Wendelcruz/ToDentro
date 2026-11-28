<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(10)->setTime(22, 0);

        return [
            'producer_id' => User::factory()->producer(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'city_id' => fn () => City::firstOrCreate(['name' => 'Belo Horizonte', 'state' => 'MG'], ['active' => true])->id,
            'neighborhood' => 'Savassi',
            'address' => 'Rua Exemplo, 100',
            'address_hidden' => true,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(6),
            'fee_payer' => 'buyer',
            'adult' => false,
            'min_age' => 0,
            'status' => 'published',
        ];
    }

    public function adult(): static
    {
        return $this->state(fn () => ['adult' => true, 'min_age' => 18]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'draft']);
    }
}
