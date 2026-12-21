<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An assessment rubric for one activity type, either for one study program
 * or (study_program_id null) for every program without its own rubric.
 *
 * @property int $id
 * @property ApprovalStage $type
 * @property int|null $study_program_id
 * @property int $version
 * @property string $passing_score
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, RubricComponent> $components
 * @property-read StudyProgram|null $studyProgram
 */
#[Fillable(['type', 'study_program_id', 'version', 'passing_score', 'notes', 'created_by'])]
class RubricVersion extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApprovalStage::class,
            'version' => 'integer',
            'passing_score' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<RubricComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(RubricComponent::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * The rubric in force for a program and activity: the program's own
     * newest version, otherwise the newest general one.
     */
    public static function current(ApprovalStage $type, int $studyProgramId): ?self
    {
        return self::query()
            ->where('type', $type)
            ->where(fn ($query) => $query->where('study_program_id', $studyProgramId)->orWhereNull('study_program_id'))
            ->orderByRaw('study_program_id is null')
            ->orderByDesc('version')
            ->first();
    }
}
