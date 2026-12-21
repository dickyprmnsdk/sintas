<?php

namespace App\Models;

use App\Enums\ExaminationOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $schedule_id
 * @property int|null $rubric_version_id
 * @property string|null $final_score
 * @property string|null $minutes_path
 * @property string|null $minutes_original_name
 * @property ExaminationOutcome $outcome
 * @property string|null $notes
 * @property int|null $finalized_by
 * @property Carbon $finalized_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $finalizer
 */
#[Fillable(['schedule_id', 'rubric_version_id', 'final_score', 'outcome', 'notes', 'minutes_path', 'minutes_original_name', 'finalized_by', 'finalized_at'])]
class ExaminationResult extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'outcome' => ExaminationOutcome::class,
            'final_score' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
