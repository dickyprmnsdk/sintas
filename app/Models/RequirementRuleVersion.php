<?php

namespace App\Models;

use App\Enums\RequirementStage;
use Database\Factories\RequirementRuleVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One immutable version of a study program's requirements for a stage.
 *
 * @property int $id
 * @property int $study_program_id
 * @property RequirementStage $stage
 * @property int $version
 * @property string|null $min_gpa
 * @property int|null $min_credits
 * @property int|null $max_d_grades
 * @property int|null $max_e_grades
 * @property bool $requires_financial_clearance
 * @property bool $requires_active_status
 * @property int $max_data_age_days
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['study_program_id', 'stage', 'version', 'min_gpa', 'min_credits', 'max_d_grades', 'max_e_grades', 'requires_financial_clearance', 'requires_active_status', 'max_data_age_days', 'created_by'])]
class RequirementRuleVersion extends Model
{
    /** @use HasFactory<RequirementRuleVersionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => RequirementStage::class,
            'version' => 'integer',
            'min_gpa' => 'decimal:2',
            'min_credits' => 'integer',
            'max_d_grades' => 'integer',
            'max_e_grades' => 'integer',
            'requires_financial_clearance' => 'boolean',
            'requires_active_status' => 'boolean',
            'max_data_age_days' => 'integer',
        ];
    }

    /**
     * The rule version currently in force for a program and stage.
     */
    public static function current(int $studyProgramId, RequirementStage $stage): ?self
    {
        return static::query()
            ->where('study_program_id', $studyProgramId)
            ->where('stage', $stage)
            ->orderByDesc('version')
            ->first();
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
