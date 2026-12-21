<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * When and where a verified registration's seminar or defense happens.
 *
 * @property int $id
 * @property int $registration_id
 * @property int|null $room_id
 * @property int|null $rubric_version_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string|null $meeting_url
 * @property string|null $notes
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Registration $registration
 * @property-read Room|null $room
 * @property-read RubricVersion|null $rubricVersion
 * @property-read Collection<int, Assessment> $assessments
 * @property-read ExaminationResult|null $result
 */
#[Fillable(['registration_id', 'room_id', 'rubric_version_id', 'starts_at', 'ends_at', 'meeting_url', 'notes', 'published_at', 'created_by'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Earliest start a schedule set or published now may have, so everyone
     * is told the required number of days ahead (SOP-35/37).
     */
    public static function earliestAnnouncedStart(): CarbonImmutable
    {
        return CarbonImmutable::now()->addDays((int) config('sintesa.schedule_notice_days'));
    }

    /**
     * @return BelongsTo<Registration, $this>
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Schedules whose time overlaps [start, end).
     *
     * @param  Builder<Schedule>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /**
     * Schedules where the lecturer sits on the panel: an assessing
     * supervisor of the thesis or an active examiner of that schedule's own
     * activity (supervisor 2 does not sit on a proposal seminar).
     *
     * @param  Builder<self>  $query
     */
    public function scopeInvolvingLecturer(Builder $query, int $lecturerId): void
    {
        $query->whereHas('registration', fn (Builder $registration) => $registration->where(function (Builder $registration) use ($lecturerId): void {
            foreach (ApprovalStage::activities() as $stage) {
                $registration->orWhere(fn (Builder $registration) => $registration
                    ->whereHas('activityPeriod', fn (Builder $period) => $period->where('type', $stage))
                    ->where(fn (Builder $panel) => $panel
                        ->whereHas('thesis.activeSupervisorAssignments', fn (Builder $assignment) => $assignment
                            ->whereIn('position', $stage->assessingSupervisorPositions())
                            ->where('lecturer_id', $lecturerId))
                        ->orWhereHas('thesis.activeExaminerAssignments', fn (Builder $assignment) => $assignment
                            ->where('stage', $stage)
                            ->whereIn('position', $stage->examinerPositions())
                            ->where('lecturer_id', $lecturerId))));
            }
        }));
    }

    /**
     * @return BelongsTo<RubricVersion, $this>
     */
    public function rubricVersion(): BelongsTo
    {
        return $this->belongsTo(RubricVersion::class);
    }

    /**
     * @return HasMany<Assessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /**
     * @return HasOne<ExaminationResult, $this>
     */
    public function result(): HasOne
    {
        return $this->hasOne(ExaminationResult::class);
    }

    /**
     * Whether every panel member has submitted a score.
     */
    public function hasCompleteAssessments(): bool
    {
        $assessorIds = array_column($this->assessors(), 'lecturer_id');

        return $assessorIds !== []
            && $this->assessments()->whereIn('lecturer_id', $assessorIds)->count() === count($assessorIds);
    }

    /**
     * The final score: the average of the panel's total scores, or null
     * while any panel member has not scored yet.
     */
    public function averageAssessmentScore(): ?float
    {
        if (! $this->hasCompleteAssessments()) {
            return null;
        }

        return round((float) $this->assessments()
            ->whereIn('lecturer_id', array_column($this->assessors(), 'lecturer_id'))
            ->avg('total_score'), 2);
    }

    /**
     * Who must assess (K11): at a proposal seminar supervisor 1 and examiner
     * 1, at a final defense both supervisors and both examiners. Each
     * activity has its own examiners, appointed by the Kaprodi.
     *
     * @return list<array{lecturer_id: int, role: string, position: int}>
     */
    public function assessors(): array
    {
        $thesis = $this->registration->thesis;
        $assessors = [];

        $supervisorPositions = $this->registration->activityPeriod->type->assessingSupervisorPositions();

        foreach ($thesis->activeSupervisorAssignments->whereIn('position', $supervisorPositions) as $assignment) {
            $assessors[] = ['lecturer_id' => $assignment->lecturer_id, 'role' => 'supervisor', 'position' => $assignment->position];
        }

        foreach ($this->registration->examiners() as $assignment) {
            $assessors[] = ['lecturer_id' => $assignment->lecturer_id, 'role' => 'examiner', 'position' => $assignment->position];
        }

        return $assessors;
    }
}
