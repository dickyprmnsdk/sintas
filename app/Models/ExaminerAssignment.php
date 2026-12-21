<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Database\Factories\ExaminerAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A lecturer serving as examiner 1 or 2 of a proposal seminar or a final
 * defense for a period of time. Each activity has its own examiners.
 *
 * @property int $id
 * @property int $thesis_id
 * @property int $lecturer_id
 * @property ApprovalStage $stage
 * @property int $position
 * @property int|null $assigned_by
 * @property Carbon $assigned_at
 * @property string|null $decree_number
 * @property Carbon|null $ended_at
 * @property int|null $ended_by
 * @property string|null $end_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['thesis_id', 'lecturer_id', 'stage', 'position', 'assigned_by', 'assigned_at', 'decree_number', 'ended_at', 'ended_by', 'end_reason'])]
class ExaminerAssignment extends Model
{
    /** @use HasFactory<ExaminerAssignmentFactory> */
    use HasFactory;

    /** @var list<int> */
    public const POSITIONS = [1, 2];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => ApprovalStage::class,
            'position' => 'integer',
            'assigned_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * @return BelongsTo<Thesis, $this>
     */
    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * @return BelongsTo<Lecturer, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }
}
