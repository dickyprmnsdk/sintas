<?php

namespace App\Models;

use App\Enums\GraduationPredicate;
use App\Enums\RegistrationStatus;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $activity_period_id
 * @property int $thesis_id
 * @property RegistrationStatus $status
 * @property Carbon $submitted_at
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $verification_notes
 * @property string|null $presentation_path
 * @property string|null $presentation_name
 * @property int|null $presentation_size
 * @property Carbon|null $presentation_uploaded_at
 * @property int|null $graduation_decision_id
 * @property string|null $graduation_gpa
 * @property GraduationPredicate|null $graduation_predicate
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ActivityPeriod $activityPeriod
 * @property-read Thesis $thesis
 * @property-read Collection<int, RegistrationDocument> $documents
 * @property-read Collection<int, RegistrationDocument> $currentDocuments
 * @property-read User|null $verifier
 * @property-read Schedule|null $schedule
 * @property-read GraduationDecision|null $graduationDecision
 */
#[Fillable(['activity_period_id', 'thesis_id', 'status', 'submitted_at', 'verified_by', 'verified_at', 'verification_notes', 'presentation_path', 'presentation_name', 'presentation_size', 'presentation_uploaded_at', 'graduation_decision_id', 'graduation_gpa', 'graduation_predicate'])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'presentation_size' => 'integer',
            'presentation_uploaded_at' => 'datetime',
            'graduation_gpa' => 'decimal:2',
            'graduation_predicate' => GraduationPredicate::class,
        ];
    }

    /**
     * @return BelongsTo<ActivityPeriod, $this>
     */
    public function activityPeriod(): BelongsTo
    {
        return $this->belongsTo(ActivityPeriod::class);
    }

    /**
     * @return BelongsTo<Thesis, $this>
     */
    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Every uploaded file, including replaced ones.
     *
     * @return HasMany<RegistrationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class)->orderBy('id');
    }

    /**
     * The file currently in use for each required document.
     *
     * @return HasMany<RegistrationDocument, $this>
     */
    public function currentDocuments(): HasMany
    {
        return $this->documents()->whereNull('replaced_at');
    }

    /**
     * Current examiners of this registration's seminar or defense, from the
     * loaded `thesis.activeExaminerAssignments` relation.
     *
     * @return Collection<int, ExaminerAssignment>
     */
    public function examiners(): Collection
    {
        return $this->thesis->activeExaminerAssignments
            ->filter(fn (ExaminerAssignment $assignment): bool => $assignment->stage === $this->activityPeriod->type
                && in_array($assignment->position, $this->activityPeriod->type->examinerPositions(), true))
            ->values();
    }

    /**
     * @return HasOne<Schedule, $this>
     */
    public function schedule(): HasOne
    {
        return $this->hasOne(Schedule::class);
    }

    /**
     * Put this registration in a graduation decree, recording the GPA of the
     * latest SEVIMA data and the predicate it earns.
     */
    public function includeInGraduationDecision(GraduationDecision $decision): void
    {
        $student = $this->thesis->student;
        $gpa = $student->latestAcademicSnapshot?->gpa;

        $this->update([
            'graduation_decision_id' => $decision->id,
            'graduation_gpa' => $gpa,
            'graduation_predicate' => GraduationPredicate::for($gpa === null ? null : (float) $gpa),
        ]);
    }

    /**
     * @return BelongsTo<GraduationDecision, $this>
     */
    public function graduationDecision(): BelongsTo
    {
        return $this->belongsTo(GraduationDecision::class);
    }
}
