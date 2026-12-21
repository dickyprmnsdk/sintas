<?php

namespace Database\Factories;

use App\Enums\ApprovalStage;
use App\Models\ExaminerAssignment;
use App\Models\Lecturer;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExaminerAssignment>
 */
class ExaminerAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thesis_id' => Thesis::factory()->withApprovedTitle(),
            'lecturer_id' => Lecturer::factory(),
            'stage' => ApprovalStage::FinalDefense,
            'position' => 1,
            'assigned_at' => now(),
        ];
    }
}
