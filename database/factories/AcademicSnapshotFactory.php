<?php

namespace Database\Factories;

use App\Enums\FinancialStatus;
use App\Models\AcademicSnapshot;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicSnapshot>
 */
class AcademicSnapshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'gpa' => fake()->randomFloat(2, 2.5, 4.0),
            'credits_earned' => fake()->numberBetween(100, 144),
            'd_grades_count' => 0,
            'e_grades_count' => 0,
            'academic_status' => 'aktif',
            'financial_status' => FinancialStatus::Cleared,
            'academic_period_code' => '20261',
            'source_updated_at' => now(),
            'synced_at' => now(),
        ];
    }
}
