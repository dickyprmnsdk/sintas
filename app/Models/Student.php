<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $sevima_id
 * @property int|null $user_id
 * @property int $study_program_id
 * @property string $nim
 * @property string $name
 * @property int|null $entry_year
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['sevima_id', 'user_id', 'study_program_id', 'nim', 'name', 'entry_year'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * @return HasMany<AcademicSnapshot, $this>
     */
    public function academicSnapshots(): HasMany
    {
        return $this->hasMany(AcademicSnapshot::class);
    }

    /**
     * The most recent academic data received from SEVIMA.
     *
     * @return HasOne<AcademicSnapshot, $this>
     */
    public function latestAcademicSnapshot(): HasOne
    {
        return $this->hasOne(AcademicSnapshot::class)->latestOfMany('synced_at');
    }

    /**
     * The student's one active final project, if started.
     *
     * @return HasOne<Thesis, $this>
     */
    public function activeThesis(): HasOne
    {
        return $this->hasOne(Thesis::class, 'active_student_id');
    }
}
