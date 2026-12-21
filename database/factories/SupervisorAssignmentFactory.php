<?php

namespace Database\Factories;

use App\Models\Lecturer;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupervisorAssignment>
 */
class SupervisorAssignmentFactory extends Factory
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
            'position' => 1,
            'assigned_at' => now(),
        ];
    }
}
