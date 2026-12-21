<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\SupervisionPeriodStatus;
use App\Services\Supervision\StageApprovalStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ThesisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A student's final project, from the first title submission onwards.
 *
 * @property int $id
 * @property int $student_id
 * @property int $study_program_id
 * @property int|null $active_student_id
 * @property string|null $title
 * @property Carbon|null $title_approved_at
 * @property Carbon|null $closed_at
 * @property int|null $closed_by
 * @property string|null $close_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['student_id', 'study_program_id', 'active_student_id', 'title', 'title_approved_at', 'closed_at', 'closed_by', 'close_reason'])]
class Thesis extends Model
{
    /** @use HasFactory<ThesisFactory> */
    use HasFactory;

    protected $table = 'theses';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title_approved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('active_student_id');
    }

    /**
     * End of the regular supervision period: two semesters after the title
     * was approved.
     */
    public function supervisionDeadline(): ?CarbonImmutable
    {
        return $this->title_approved_at === null
            ? null
            : CarbonImmutable::instance($this->title_approved_at)->addMonths((int) config('sintesa.supervision_period.months'));
    }

    /**
     * End of the extension; after it the student must change the title.
     */
    public function extensionDeadline(): ?CarbonImmutable
    {
        return $this->supervisionDeadline()?->addMonths((int) config('sintesa.supervision_period.extension_months'));
    }

    /**
     * Null when the period does not apply: no approved title yet, or the
     * final defense is already passed.
     */
    public function supervisionPeriodStatus(CarbonInterface $now): ?SupervisionPeriodStatus
    {
        if ($this->title_approved_at === null || in_array($this->latestFinalDefenseResult()?->outcome, [ExaminationOutcome::Passed, ExaminationOutcome::PassedWithRevision], true)) {
            return null;
        }

        return match (true) {
            $now->lessThan($this->supervisionDeadline()) => SupervisionPeriodStatus::OnTrack,
            $now->lessThan($this->extensionDeadline()) => SupervisionPeriodStatus::Extension,
            default => SupervisionPeriodStatus::Overdue,
        };
    }

    public function hasApprovedTitle(): bool
    {
        return $this->title_approved_at !== null;
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * @return HasMany<TitleSubmission, $this>
     */
    public function titleSubmissions(): HasMany
    {
        return $this->hasMany(TitleSubmission::class);
    }

    /**
     * @return HasOne<TitleSubmission, $this>
     */
    public function latestTitleSubmission(): HasOne
    {
        return $this->hasOne(TitleSubmission::class)->latestOfMany();
    }

    /**
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function supervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class);
    }

    /**
     * Current supervisor 1 and 2.
     *
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function activeSupervisorAssignments(): HasMany
    {
        return $this->hasMany(SupervisorAssignment::class)->whereNull('ended_at')->orderBy('position');
    }

    /**
     * Every examiner assignment, including replaced ones.
     *
     * @return HasMany<ExaminerAssignment, $this>
     */
    public function examinerAssignments(): HasMany
    {
        return $this->hasMany(ExaminerAssignment::class);
    }

    /**
     * Current examiners of every activity (proposal seminar and final defense).
     *
     * @return HasMany<ExaminerAssignment, $this>
     */
    public function activeExaminerAssignments(): HasMany
    {
        return $this->hasMany(ExaminerAssignment::class)->whereNull('ended_at')->orderBy('position');
    }

    /**
     * Current examiners of one activity, in the positions that activity has.
     *
     * @return HasMany<ExaminerAssignment, $this>
     */
    public function activeExaminersFor(ApprovalStage $stage): HasMany
    {
        return $this->activeExaminerAssignments()
            ->where('stage', $stage)
            ->whereIn('position', $stage->examinerPositions());
    }

    /**
     * Current supervisors who sit on the panel of one activity.
     *
     * @return HasMany<SupervisorAssignment, $this>
     */
    public function assessingSupervisorsFor(ApprovalStage $stage): HasMany
    {
        return $this->activeSupervisorAssignments()->whereIn('position', $stage->assessingSupervisorPositions());
    }

    /**
     * Whether every panel seat of the activity is filled: the assessing
     * supervisors and the examiners.
     */
    public function hasFullPanelFor(ApprovalStage $stage): bool
    {
        return $this->assessingSupervisorsFor($stage)->count() === count($stage->assessingSupervisorPositions())
            && $this->activeExaminersFor($stage)->count() === count($stage->examinerPositions());
    }

    /**
     * Verified seminar or defense registrations whose result is not
     * finalized yet: the activities that still need examiners.
     *
     * @return HasMany<Registration, $this>
     */
    public function openActivityRegistrations(): HasMany
    {
        return $this->registrations()
            ->where('status', RegistrationStatus::Verified)
            ->whereHas('activityPeriod', fn (Builder $period) => $period->whereIn('type', ApprovalStage::activities()))
            ->whereDoesntHave('schedule.result');
    }

    /**
     * The activity whose examiners the Kaprodi assigns now: an open final
     * defense, otherwise an open proposal seminar; null when neither is open.
     * Uses the loaded `openActivityRegistrations.activityPeriod` relation.
     */
    public function examinerStage(): ?ApprovalStage
    {
        $types = $this->openActivityRegistrations->map(fn (Registration $registration): ApprovalStage => $registration->activityPeriod->type);

        foreach ([ApprovalStage::FinalDefense, ApprovalStage::ProposalSeminar] as $stage) {
            if ($types->contains($stage)) {
                return $stage;
            }
        }

        return null;
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * The final-defense result that asked for revisions, if the latest final
     * defense of this thesis was passed with revision.
     */
    public function revisionResult(): ?ExaminationResult
    {
        $result = $this->latestFinalDefenseResult();

        return $result?->outcome === ExaminationOutcome::PassedWithRevision ? $result : null;
    }

    /**
     * The newest finalized final-defense result of this thesis.
     */
    public function latestFinalDefenseResult(): ?ExaminationResult
    {
        return ExaminationResult::query()
            ->whereHas('schedule.registration', fn ($query) => $query
                ->where('thesis_id', $this->id)
                ->whereHas('activityPeriod', fn ($period) => $period->where('type', ApprovalStage::FinalDefense)))
            ->latest('finalized_at')
            ->first();
    }

    /**
     * Whether the proposal seminar was passed. Levels without a proposal
     * seminar (D3) go straight to the final defense.
     */
    public function hasPassedProposalSeminar(): bool
    {
        if (! $this->studyProgram->level->requiresProposalSeminar()) {
            return true;
        }

        return ExaminationResult::query()
            ->whereIn('outcome', [ExaminationOutcome::Passed, ExaminationOutcome::PassedWithRevision])
            ->whereHas('schedule.registration', fn ($query) => $query
                ->where('thesis_id', $this->id)
                ->whereHas('activityPeriod', fn ($period) => $period->where('type', ApprovalStage::ProposalSeminar)))
            ->exists();
    }

    /**
     * Whether the student finished the final defense: passed outright, or
     * passed with revision and both supervisors approved the revision.
     */
    public function hasCompletedFinalDefense(): bool
    {
        $result = $this->latestFinalDefenseResult();

        return match ($result?->outcome) {
            ExaminationOutcome::Passed => true,
            ExaminationOutcome::PassedWithRevision => app(StageApprovalStatus::class)->isComplete($this, ApprovalStage::Revision),
            default => false,
        };
    }

    /**
     * Lecturers taking part in this thesis's seminar or defense: the
     * assessing supervisors plus the examiners of that activity.
     *
     * @return list<int>
     */
    public function participantLecturerIds(ApprovalStage $stage): array
    {
        $ids = $this->assessingSupervisorsFor($stage)->pluck('lecturer_id')
            ->merge($this->activeExaminersFor($stage)->pluck('lecturer_id'));

        return array_values($ids->map(fn (mixed $id): int => (int) $id)->unique()->all());
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<StageApproval, $this>
     */
    public function stageApprovals(): HasMany
    {
        return $this->hasMany(StageApproval::class);
    }
}
