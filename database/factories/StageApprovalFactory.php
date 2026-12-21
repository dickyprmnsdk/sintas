<?php

namespace Database\Factories;

use App\Enums\ApprovalStage;
use App\Models\DocumentVersion;
use App\Models\StageApproval;
use App\Models\SupervisorAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StageApproval>
 */
class StageApprovalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supervisor_assignment_id' => SupervisorAssignment::factory(),
            'thesis_id' => fn (array $attributes) => SupervisorAssignment::query()->whereKey($attributes['supervisor_assignment_id'])->value('thesis_id'),
            'stage' => ApprovalStage::ProposalSeminar,
            'document_version_id' => DocumentVersion::factory(),
            'approved_at' => now(),
        ];
    }
}
