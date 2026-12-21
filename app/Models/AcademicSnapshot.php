<?php

namespace App\Models;

use App\Enums\FinancialStatus;
use Database\Factories\AcademicSnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Academic data for a student as reported by SEVIMA at a point in time.
 *
 * @property int $id
 * @property int $student_id
 * @property int|null $sync_run_id
 * @property string|null $gpa
 * @property int|null $credits_earned
 * @property int|null $d_grades_count
 * @property int|null $e_grades_count
 * @property string|null $academic_status
 * @property FinancialStatus|null $financial_status
 * @property string|null $academic_period_code
 * @property Carbon|null $source_updated_at
 * @property Carbon $synced_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['student_id', 'sync_run_id', 'gpa', 'credits_earned', 'd_grades_count', 'e_grades_count', 'academic_status', 'financial_status', 'academic_period_code', 'source_updated_at', 'synced_at'])]
class AcademicSnapshot extends Model
{
    /** @use HasFactory<AcademicSnapshotFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gpa' => 'decimal:2',
            'credits_earned' => 'integer',
            'd_grades_count' => 'integer',
            'e_grades_count' => 'integer',
            'financial_status' => FinancialStatus::class,
            'source_updated_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<SyncRun, $this>
     */
    public function syncRun(): BelongsTo
    {
        return $this->belongsTo(SyncRun::class);
    }
}
