<?php

namespace App\Actions\Thesis;

use App\Enums\RegistrationStatus;
use App\Enums\SupervisionPeriodStatus;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * "Ganti judul" (Pedoman Akademik Pasal 72): once the supervision period and
 * its extension have run out, the Kaprodi closes the thesis. Its supervisors
 * and examiners are ended and its history is kept; the student then submits
 * a new title, which starts a new thesis. A seminar or defense still in
 * progress must be settled first, so no registration is left behind.
 */
class CloseThesisForNewTitle
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws ValidationException when the extension has not run out yet or a registration is still open
     */
    public function handle(Thesis $thesis, User $actor, string $reason): void
    {
        DB::transaction(function () use ($thesis, $actor, $reason): void {
            $locked = Thesis::query()->whereKey($thesis->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now();

            if ($locked->active_student_id === null || $locked->supervisionPeriodStatus($now) !== SupervisionPeriodStatus::Overdue) {
                throw ValidationException::withMessages(['reason' => __('validation.custom.title_change_not_due')]);
            }

            $hasOpenRegistration = $locked->registrations()
                ->where(fn ($query) => $query
                    ->whereIn('status', [RegistrationStatus::Submitted, RegistrationStatus::RevisionRequested])
                    ->orWhere(fn (Builder $query) => $query->where('status', RegistrationStatus::Verified)->whereDoesntHave('schedule.result')))
                ->exists();

            if ($hasOpenRegistration) {
                throw ValidationException::withMessages(['reason' => __('validation.custom.title_change_registration_open')]);
            }

            $ended = ['ended_at' => $now, 'ended_by' => $actor->id, 'end_reason' => $reason];
            $locked->activeSupervisorAssignments()->update($ended);
            $locked->activeExaminerAssignments()->update($ended);

            $locked->update([
                'active_student_id' => null,
                'closed_at' => $now,
                'closed_by' => $actor->id,
                'close_reason' => $reason,
            ]);

            $student = $locked->student;

            $this->audit->record('thesis.closed', $locked, "{$student->nim} · {$student->name}", [
                'title' => $locked->title,
                'reason' => $reason,
            ], $actor);

            $student->user?->notify(new ActivityNotification('titleChangeRequired', [
                'title' => (string) $locked->title,
            ], route('mahasiswa.title.show', absolute: false)));
        });
    }
}
