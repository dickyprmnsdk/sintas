<?php

namespace App\Actions\Thesis;

use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Enums\TitleSubmissionStatus;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Eligibility\EligibilityChecker;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * A student proposes alternative final project titles at once; the Kaprodi
 * later approves one of them.
 *
 * Eligibility is checked again inside the transaction and stored with the
 * submission (result, rule version, and academic snapshot), so the decision
 * can later be traced to the data that allowed it.
 */
class SubmitTitle
{
    public function __construct(
        private readonly EligibilityChecker $checker,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{title: string, summary: string}>  $titles  in the student's order of preference
     *
     * @throws AuthorizationException when the student is not eligible
     * @throws ValidationException when a title is pending or already approved
     */
    public function handle(User $user, array $titles): TitleSubmission
    {
        return DB::transaction(function () use ($user, $titles): TitleSubmission {
            /* Serialise submissions of the same student. */
            $student = Student::query()->whereKey($user->student?->id)->lockForUpdate()->first();

            if ($student === null) {
                throw new AuthorizationException;
            }

            $eligibility = $this->checker->check($student, RequirementStage::TitleSubmission);

            if (! $eligibility->isEligible()) {
                throw new AuthorizationException;
            }

            $thesis = $student->activeThesis ?? Thesis::create([
                'student_id' => $student->id,
                'study_program_id' => $student->study_program_id,
                'active_student_id' => $student->id,
            ]);

            if ($thesis->hasApprovedTitle()) {
                throw ValidationException::withMessages(['titles' => __('validation.custom.title_already_approved', ['work' => mb_strtolower($thesis->studyProgram->level->workTitle())])]);
            }

            if ($thesis->titleSubmissions()->where('status', TitleSubmissionStatus::Submitted)->exists()) {
                throw ValidationException::withMessages(['titles' => __('validation.custom.title_pending')]);
            }

            $submission = $thesis->titleSubmissions()->create([
                'status' => TitleSubmissionStatus::Submitted,
                'submitted_at' => CarbonImmutable::now(),
                'eligibility' => $eligibility->toArray(),
                'requirement_rule_version_id' => $eligibility->rule?->id,
                'academic_snapshot_id' => $eligibility->snapshot?->id,
            ]);

            foreach ($titles as $index => $option) {
                $submission->options()->create([
                    'position' => $index + 1,
                    'title' => $option['title'],
                    'summary' => $option['summary'],
                ]);
            }

            $this->audit->record('title.submitted', $submission, "{$student->nim} · {$student->name}", [
                'titles' => array_column($titles, 'title'),
                'eligibility' => $eligibility->status->value,
                'requirement_rule_version_id' => $eligibility->rule?->id,
            ], $user);

            $kaprodis = User::query()
                ->whereHas('programScopes', fn ($query) => $query
                    ->where('role', Role::Kaprodi)
                    ->where('study_program_id', $thesis->study_program_id))
                ->get();

            Notification::send($kaprodis, new ActivityNotification('titleSubmitted', [
                'student' => $student->name,
            ], route('prodi.title-submissions.index', absolute: false)));

            return $submission;
        });
    }
}
