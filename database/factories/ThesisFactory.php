<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Thesis>
 */
class ThesisFactory extends Factory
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
            'study_program_id' => fn (array $attributes) => Student::query()->whereKey($attributes['student_id'])->value('study_program_id'),
            'active_student_id' => fn (array $attributes) => $attributes['student_id'],
        ];
    }

    /**
     * A thesis whose title the Kaprodi has approved.
     */
    public function withApprovedTitle(): static
    {
        return $this->state(fn (array $attributes) => [
            'title' => 'Pengaruh Literasi Keuangan terhadap Keputusan Investasi Mahasiswa',
            'title_approved_at' => now(),
        ]);
    }
}
