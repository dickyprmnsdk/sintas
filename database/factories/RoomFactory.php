<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Ruang '.fake()->unique()->numberBetween(100, 999),
            'location' => 'Gedung A',
            'capacity' => 20,
            'meeting_url' => null,
            'is_active' => true,
        ];
    }
}
