<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One assessor's scores for a scheduled seminar/defense.
 *
 * @property int $id
 * @property int $schedule_id
 * @property int $lecturer_id
 * @property string $role supervisor|examiner
 * @property int $position
 * @property int $rubric_version_id
 * @property string $total_score
 * @property string|null $notes
 * @property Carbon $submitted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, AssessmentItem> $items
 * @property-read Lecturer $lecturer
 * @property-read Schedule $schedule
 */
#[Fillable(['schedule_id', 'lecturer_id', 'role', 'position', 'rubric_version_id', 'total_score', 'notes', 'submitted_at'])]
class Assessment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'total_score' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AssessmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
