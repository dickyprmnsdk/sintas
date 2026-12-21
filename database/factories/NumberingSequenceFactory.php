<?php

namespace Database\Factories;

use App\Enums\SequenceReset;
use App\Models\NumberingSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NumberingSequence>
 */
class NumberingSequenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module' => 'modul_'.fake()->unique()->numberBetween(1, 99999),
            'prefix' => 'SK',
            'format' => '{prefix}/{year}/{roman_month}/{seq}',
            'next_number' => 1,
            'increment' => 1,
            'padding' => 3,
            'reset_type' => SequenceReset::Yearly,
        ];
    }
}
