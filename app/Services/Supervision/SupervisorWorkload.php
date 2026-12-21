<?php

namespace App\Services\Supervision;

use App\Models\SupervisorAssignment;

/**
 * Current supervision load of each lecturer. The quota is a reference for
 * the Kaprodi, not a hard rule: lecturers of any program may supervise as
 * supervisor 1 or 2, and the Kaprodi may confirm an assignment above it.
 */
class SupervisorWorkload
{
    /**
     * Reference number of active supervisions per lecturer; null when the
     * quota is switched off (0).
     */
    public function quota(): ?int
    {
        $quota = (int) config('sintesa.supervisor_quota');

        return $quota > 0 ? $quota : null;
    }

    /**
     * @return array<int, int> lecturer id => active supervisions
     */
    public function counts(): array
    {
        return SupervisorAssignment::query()
            ->active()
            ->selectRaw('lecturer_id, count(*) as total')
            ->groupBy('lecturer_id')
            ->pluck('total', 'lecturer_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * Whether the lecturer already reached the reference quota.
     */
    public function isFull(int $lecturerId): bool
    {
        $quota = $this->quota();

        return $quota !== null
            && SupervisorAssignment::query()->active()->where('lecturer_id', $lecturerId)->count() >= $quota;
    }
}
