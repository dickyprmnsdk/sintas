<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyProgram>
 */
class StudyProgramFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('PRD-###'),
            'name' => fake()->randomElement(['Manajemen', 'Akuntansi', 'Ekonomi Syariah', 'Bisnis Digital']).' '.fake()->unique()->numberBetween(1, 9999),
            'level' => EducationLevel::S1,
        ];
    }

    public function level(EducationLevel $level): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => $level,
        ]);
    }
}
