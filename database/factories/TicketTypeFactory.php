<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketType>
 */
class TicketTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'kind' => 'geral',
            'name' => 'Inteira',
            'price_cents' => 5000,
            'quantity' => 100,
            'color' => '#F5C451',
            'active' => true,
            'sort' => 0,
        ];
    }

    public function kind(string $kind): static
    {
        return $this->state(fn () => ['kind' => $kind, 'name' => '1º lote', 'color' => null]);
    }
}
