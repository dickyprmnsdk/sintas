<?php

namespace App\Services\Supervision;

use App\Enums\ApprovalStage;
use App\Models\StageApproval;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;

/**
 * Whether a stage has the formal approval of both current supervisors (K03).
 *
 * A stage is complete only when supervisor 1 and supervisor 2 each hold an
 * active approval through their current assignment AND both approvals point
 * to the same draft version, so two approvals of different drafts are never
 * combined into one.
 */
class StageApprovalStatus
{
    public function isComplete(Thesis $thesis, ApprovalStage $stage): bool
    {
        return $this->summary($thesis, $stage)['complete'];
    }

    /**
     * @return array{
     *     stage: string,
     *     complete: bool,
     *     same_version: bool,
     *     positions: list<array{position: int, lecturer: string|null, approved: bool, document_version_id: int|null, approved_at: string|null}>
     * }
     */
    public function summary(Thesis $thesis, ApprovalStage $stage): array
    {
        $assignments = $thesis->activeSupervisorAssignments()->with('lecturer:id,name')->get()->keyBy('position');

        $approvals = StageApproval::query()
            ->active()
            ->where('thesis_id', $thesis->id)
            ->where('stage', $stage)
            ->whereIn('supervisor_assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('supervisor_assignment_id');

        $positions = [];

        foreach (SupervisorAssignment::POSITIONS as $position) {
            $assignment = $assignments->get($position);
            $approval = $assignment === null ? null : $approvals->get($assignment->id);

            $positions[] = [
                'position' => $position,
                'lecturer' => $assignment?->lecturer->name,
                'approved' => $approval !== null,
                'document_version_id' => $approval?->document_version_id,
                'approved_at' => $approval?->approved_at->toIso8601String(),
            ];
        }

        $versionIds = array_column($positions, 'document_version_id');
        $allApproved = count(array_filter(array_column($positions, 'approved'))) === count(SupervisorAssignment::POSITIONS);
        $sameVersion = $allApproved && count(array_unique($versionIds)) === 1;

        return [
            'stage' => $stage->value,
            'complete' => $allApproved && $sameVersion,
            'same_version' => $sameVersion,
            'positions' => $positions,
        ];
    }
}
