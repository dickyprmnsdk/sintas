<?php

namespace Database\Factories;

use App\Enums\TitleSubmissionStatus;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitleSubmission>
 */
class TitleSubmissionFactory extends Factory
{
    /**
     * Alternative titles given to every submission created by this factory.
     *
     * @var list<string>
     */
    public const array TITLES = [
        'Analisis Kinerja Keuangan Bank Umum Syariah di Indonesia',
        'Pengaruh Literasi Keuangan terhadap Keputusan Investasi Mahasiswa',
        'Strategi Pemasaran Digital UMKM Batik di Kabupaten Bogor',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'thesis_id' => Thesis::factory(),
            'status' => TitleSubmissionStatus::Submitted,
            'submitted_at' => now(),
            'eligibility' => ['status' => 'eligible', 'reason' => null, 'items' => [], 'rule' => null, 'snapshot' => null],
        ];
    }

    /**
     * Give each submission the configured number of alternative titles.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (TitleSubmission $submission): void {
            if ($submission->options()->exists()) {
                return;
            }

            foreach (array_slice(self::TITLES, 0, (int) config('sintesa.title_submission.options')) as $index => $title) {
                $submission->options()->create([
                    'position' => $index + 1,
                    'title' => $title,
                    'summary' => str_repeat('Penelitian ini membahas topik yang diusulkan secara mendalam. ', 2),
                ]);
            }
        });
    }
}
