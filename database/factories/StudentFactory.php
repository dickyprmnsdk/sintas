<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_program_id' => StudyProgram::factory(),
            'nim' => fake()->unique()->numerify('20########'),
            'name' => fake()->name(),
            'entry_year' => fake()->numberBetween(2018, 2026),
        ];
    }
}
