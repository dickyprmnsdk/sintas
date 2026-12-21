<?php

namespace App\Actions\Thesis;

use App\Enums\ApprovalStage;
use App\Models\ExaminerAssignment;
use App\Models\Lecturer;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Numbering\NumberGenerator;
use App\Services\Scheduling\ExaminerWorkload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Set examiner 1 and 2 of a proposal seminar or final defense (K06). A position whose lecturer
 * changes has its current assignment ended with actor and reason; unchanged
 * positions stay as they are. Choosing a lecturer above the examination
 * quota (SOP-36) is allowed once the Kaprodi confirmed it; the audit log
 * records it.
 */
class AssignExaminers
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ExaminerWorkload $workload,
        private readonly NumberGenerator $numbers,
    ) {}

    /**
     * @param  array<int, int>  $lecturerIdsByPosition  position (1 or 2) => lecturer id
     */
    public function handle(Thesis $thesis, ApprovalStage $stage, User $actor, array $lecturerIdsByPosition, ?string $reason): void
    {
        DB::transaction(function () use ($thesis, $stage, $actor, $lecturerIdsByPosition, $reason): void {
            Thesis::query()->whereKey($thesis->id)->lockForUpdate()->first();

            $current = $thesis->activeExaminersFor($stage)->get()->keyBy('position');
            $now = CarbonImmutable::now();
            /* One decree covers every position changed in this appointment. */
            $decreeNumber = null;
            $student = $thesis->student;

            foreach ($lecturerIdsByPosition as $position => $lecturerId) {
                /** @var ExaminerAssignment|null $existing */
                $existing = $current->get($position);

                if ($existing?->lecturer_id === $lecturerId) {
                    continue;
                }

                $isOverQuota = $this->workload->isFull($lecturerId);

                $existing?->update([
                    'ended_at' => $now,
                    'ended_by' => $actor->id,
                    'end_reason' => $reason,
                ]);

                $decreeNumber ??= $this->numbers->nextIfConfigured((string) config('sintesa.examiner_decree_sequence'), $now);

                $assignment = $thesis->examinerAssignments()->create([
                    'lecturer_id' => $lecturerId,
                    'stage' => $stage,
                    'position' => $position,
                    'assigned_by' => $actor->id,
                    'assigned_at' => $now,
                    'decree_number' => $decreeNumber,
                ]);

                $lecturer = Lecturer::query()->with('user')->find($lecturerId);

                $this->audit->record('examiner.assigned', $assignment, "{$student->nim} · {$student->name}", [
                    'stage' => $stage->value,
                    'position' => $position,
                    'decree_number' => $decreeNumber,
                    'lecturer' => $lecturer?->name,
                    'replaced_lecturer' => $existing === null ? null : Lecturer::query()->whereKey($existing->lecturer_id)->value('name'),
                    'reason' => $existing === null ? null : $reason,
                    'over_quota' => $isOverQuota,
                ], $actor);

                $lecturer?->user?->notify(new ActivityNotification($stage === ApprovalStage::ProposalSeminar ? 'seminarExaminerAssigned' : 'examinerAssigned', [
                    'position' => $position,
                    'student' => $student->name,
                ], route('dosen.schedules.index', absolute: false)));
            }
        });
    }
}
