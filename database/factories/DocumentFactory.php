<?php

namespace Database\Factories;

use App\Enums\DocumentStage;
use App\Models\Document;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thesis_id' => Thesis::factory(),
            'stage' => DocumentStage::Proposal,
            'topic' => 'Bab '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
