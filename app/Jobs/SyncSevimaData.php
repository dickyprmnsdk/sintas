<?php

namespace App\Jobs;

use App\Enums\SyncStatus;
use App\Models\SyncRun;
use App\Services\Sevima\SevimaSynchronizer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs one SEVIMA synchronisation in the background.
 *
 * The synchroniser is idempotent, so a retry after a transient failure
 * (e.g. SEVIMA unreachable) safely continues where data is missing.
 */
class SyncSevimaData implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60];

    /**
     * Kept below the database queue's 90-second retry_after.
     */
    public int $timeout = 75;

    public function __construct(public SyncRun $syncRun) {}

    public function handle(SevimaSynchronizer $synchronizer): void
    {
        $synchronizer->run($this->syncRun);
    }

    /**
     * Mark the run as failed once all attempts are exhausted. SEVIMA being
     * unavailable never changes any student's eligibility.
     */
    public function failed(?Throwable $exception): void
    {
        $this->syncRun->update([
            'status' => SyncStatus::Failed,
            'finished_at' => CarbonImmutable::now(),
            'error_message' => Str::limit($exception?->getMessage() ?? 'Unknown error', 1000),
        ]);
    }
}
