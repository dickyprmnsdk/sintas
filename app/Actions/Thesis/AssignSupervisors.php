<?php

namespace App\Actions\Thesis;

use App\Models\Lecturer;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Numbering\NumberGenerator;
use App\Services\Supervision\ConversationManager;
use App\Services\Supervision\SupervisorWorkload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Set supervisor 1 and 2 of a thesis. A position whose lecturer changes has
 * its current assignment ended (with actor and reason) before the new one is
 * added; unchanged positions are left as they are. A lecturer above the
 * supervision quota may be chosen once the Kaprodi confirmed it; the audit
 * log records it.
 */
class AssignSupervisors
{
    public function __construct(
        private readonly ConversationManager $conversations,
        private readonly AuditLogger $audit,
        private readonly NumberGenerator $numbers,
        private readonly SupervisorWorkload $workload,
    ) {}

    /**
     * @param  array<int, int>  $lecturerIdsByPosition  position (1 or 2) => lecturer id
     */
    public function handle(Thesis $thesis, User $actor, array $lecturerIdsByPosition, ?string $reason): void
    {
        DB::transaction(function () use ($thesis, $actor, $lecturerIdsByPosition, $reason): void {
            Thesis::query()->whereKey($thesis->id)->lockForUpdate()->first();

            $current = $thesis->supervisorAssignments()->active()->get()->keyBy('position');
            $now = CarbonImmutable::now();
            /* One decree covers every position changed in this appointment. */
            $decreeNumber = null;

            foreach ($lecturerIdsByPosition as $position => $lecturerId) {
                /** @var SupervisorAssignment|null $existing */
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

                $decreeNumber ??= $this->numbers->nextIfConfigured((string) config('sintesa.supervisor_decree_sequence'), $now);

                $assignment = $thesis->supervisorAssignments()->create([
                    'lecturer_id' => $lecturerId,
                    'position' => $position,
                    'assigned_by' => $actor->id,
                    'assigned_at' => $now,
                    'decree_number' => $decreeNumber,
                ]);

                $student = $thesis->student;

                $this->audit->record('supervisor.assigned', $assignment, "{$student->nim} · {$student->name}", [
                    'position' => $position,
                    'decree_number' => $decreeNumber,
                    'lecturer' => Lecturer::query()->whereKey($lecturerId)->value('name'),
                    'replaced_lecturer' => $existing === null ? null : Lecturer::query()->whereKey($existing->lecturer_id)->value('name'),
                    'reason' => $existing === null ? null : $reason,
                    'over_quota' => $isOverQuota,
                ], $actor);

                /* Each supervisor gets their own private chat with the student (K12). */
                $this->conversations->ensureFor($assignment);

                $lecturer = Lecturer::query()->with('user')->find($lecturerId);

                $student->user?->notify(new ActivityNotification('supervisorAssigned', [
                    'position' => $position,
                    'lecturer' => (string) $lecturer?->name,
                ], route('mahasiswa.title.show', absolute: false)));

                $lecturer?->user?->notify(new ActivityNotification('supervisionAssigned', [
                    'position' => $position,
                    'student' => $student->name,
                ], route('dosen.supervisions.index', absolute: false)));
            }
        });
    }
}
