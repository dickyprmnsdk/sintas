<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\SupervisorAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supervisor_assignment_id' => SupervisorAssignment::factory(),
            'thesis_id' => fn (array $attributes) => SupervisorAssignment::query()->whereKey($attributes['supervisor_assignment_id'])->value('thesis_id'),
        ];
    }
}
