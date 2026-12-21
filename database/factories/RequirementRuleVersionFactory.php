<?php

namespace Database\Factories;

use App\Enums\RequirementStage;
use App\Models\RequirementRuleVersion;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequirementRuleVersion>
 */
class RequirementRuleVersionFactory extends Factory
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
            'stage' => RequirementStage::TitleSubmission,
            'version' => 1,
            'min_gpa' => 2.75,
            'min_credits' => 120,
            'requires_financial_clearance' => true,
            'requires_active_status' => true,
            'max_data_age_days' => 7,
        ];
    }
}
