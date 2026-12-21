<?php

namespace Database\Factories;

use App\Enums\ApprovalStage;
use App\Models\ActivityPeriod;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityPeriod>
 */
class ActivityPeriodFactory extends Factory
{
    /**
     * An open proposal-seminar period by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'type' => ApprovalStage::ProposalSeminar,
            'name' => 'Gelombang '.fake()->unique()->numberBetween(1, 999),
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addWeek(),
            'quota' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => now()->subWeeks(2),
            'closes_at' => now()->subWeek(),
        ]);
    }
}
