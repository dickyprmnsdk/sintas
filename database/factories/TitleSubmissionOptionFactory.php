<?php

namespace Database\Factories;

use App\Models\TitleSubmission;
use App\Models\TitleSubmissionOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitleSubmissionOption>
 */
class TitleSubmissionOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_submission_id' => TitleSubmission::factory(),
            'position' => 1,
            'title' => 'Analisis Kinerja Keuangan Bank Umum Syariah di Indonesia',
            'summary' => str_repeat('Penelitian ini menganalisis kinerja keuangan. ', 3),
        ];
    }
}
