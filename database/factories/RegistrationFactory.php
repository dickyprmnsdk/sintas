<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\ActivityPeriod;
use App\Models\Registration;
use App\Models\Thesis;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'activity_period_id' => ActivityPeriod::factory(),
            'thesis_id' => Thesis::factory()->withApprovedTitle(),
            'status' => RegistrationStatus::Submitted,
            'submitted_at' => now(),
        ];
    }
}
