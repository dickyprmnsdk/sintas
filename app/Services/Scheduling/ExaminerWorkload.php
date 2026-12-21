<?php

namespace App\Services\Scheduling;

use App\Models\AcademicPeriod;
use App\Models\ExaminerAssignment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Examination load of each lecturer in the active semester. The SOP-36
 * number is a reference for the Kaprodi, not a hard rule: the Kaprodi may
 * confirm an assignment above it. Replaced assignments do not count.
 */
class ExaminerWorkload
{
    /**
     * Reference number of examinations per lecturer per semester; null when
     * the quota is switched off (0).
     */
    public function quota(): ?int
    {
        $quota = (int) config('sintesa.examiner_quota_per_semester');

        return $quota > 0 ? $quota : null;
    }

    /**
     * The semester the quota applies to; without an active academic period
     * no quota is enforced.
     */
    public function semester(): ?AcademicPeriod
    {
        return AcademicPeriod::query()->where('is_active', true)->first();
    }

    /**
     * @return array<int, int> lecturer id => examinations this semester
     */
    public function counts(): array
    {
        $semester = $this->semester();

        if ($semester === null) {
            return [];
        }

        return $this->countedIn($semester)
            ->selectRaw('lecturer_id, count(*) as total')
            ->groupBy('lecturer_id')
            ->pluck('total', 'lecturer_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * Whether the lecturer already reached the reference quota of the active semester.
     */
    public function isFull(int $lecturerId): bool
    {
        $semester = $this->semester();
        $quota = $this->quota();

        return $semester !== null
            && $quota !== null
            && $this->countedIn($semester)->where('lecturer_id', $lecturerId)->count() >= $quota;
    }

    /**
     * @return Builder<ExaminerAssignment>
     */
    private function countedIn(AcademicPeriod $semester): Builder
    {
        return ExaminerAssignment::query()
            ->active()
            ->whereBetween('assigned_at', [$semester->starts_on->startOfDay(), $semester->ends_on->endOfDay()]);
    }
}
