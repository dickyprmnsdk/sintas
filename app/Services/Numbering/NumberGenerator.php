<?php

namespace App\Services\Numbering;

use App\Models\NumberingSequence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Hands out document numbers from Manajemen Nomor Urut. The sequence row is
 * locked while a number is taken, so two requests never get the same one.
 */
class NumberGenerator
{
    /**
     * Take the next number of a module, e.g. next('sk_pembimbing') →
     * "SK/2026/XI/007".
     */
    public function next(string $module, ?CarbonImmutable $date = null): string
    {
        $date ??= CarbonImmutable::now();

        return DB::transaction(function () use ($module, $date): string {
            $sequence = NumberingSequence::query()->where('module', $module)->lockForUpdate()->firstOrFail();

            $number = $sequence->shouldReset($date) ? 1 : $sequence->next_number;

            $sequence->update([
                'next_number' => $number + $sequence->increment,
                'year' => $date->year,
                'month' => $date->month,
            ]);

            return $sequence->render($number, $date);
        });
    }

    /**
     * The next number of a module, or null when Manajemen Nomor Urut has no
     * such module yet.
     */
    public function nextIfConfigured(string $module, ?CarbonImmutable $date = null): ?string
    {
        if (NumberingSequence::query()->where('module', $module)->doesntExist()) {
            return null;
        }

        return $this->next($module, $date);
    }
}
