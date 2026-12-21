<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Carbon\CarbonInterface;
use Database\Factories\ActivityPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A registration window for proposal seminars or final defenses of one
 * study program. `type` reuses the approval stage the registration needs.
 *
 * @property int $id
 * @property int $study_program_id
 * @property ApprovalStage $type
 * @property string $name
 * @property Carbon $opens_at
 * @property Carbon $closes_at
 * @property int|null $quota
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StudyProgram $studyProgram
 * @property-read Collection<int, DocumentType> $documentTypes
 * @property-read Collection<int, Registration> $registrations
 */
#[Fillable(['study_program_id', 'type', 'name', 'opens_at', 'closes_at', 'quota', 'notes', 'created_by'])]
class ActivityPeriod extends Model
{
    /** @use HasFactory<ActivityPeriodFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApprovalStage::class,
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'quota' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * Documents a student must upload to register.
     *
     * @return BelongsToMany<DocumentType, $this>
     */
    public function documentTypes(): BelongsToMany
    {
        return $this->belongsToMany(DocumentType::class)->orderBy('name');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isOpen(CarbonInterface $now): bool
    {
        return $now->greaterThanOrEqualTo($this->opens_at) && $now->lessThanOrEqualTo($this->closes_at);
    }

    /**
     * Whether the quota is used up by registrations that are still in play.
     */
    public function isFull(): bool
    {
        return $this->quota !== null && $this->registrations()->whereIn('status', ['submitted', 'revision_requested', 'verified'])->count() >= $this->quota;
    }
}
