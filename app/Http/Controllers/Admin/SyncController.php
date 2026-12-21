<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SyncStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Jobs\SyncSevimaData;
use App\Models\SyncRun;
use App\Services\Audit\AuditLogger;
use App\Services\Sevima\SevimaClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SyncController extends Controller
{
    /**
     * Show the sync history and whether a run is in progress.
     */
    public function index(ListingRequest $request): Response
    {
        $syncRuns = SyncRun::query()
            ->with('triggeredBy:id,name')
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (SyncRun $run): array => [
                'id' => $run->id,
                'status' => $run->status->value,
                'is_demo' => $run->is_demo,
                'triggered_by' => $run->triggeredBy?->name,
                'created_at' => $run->created_at?->toIso8601String(),
                'started_at' => $run->started_at?->toIso8601String(),
                'finished_at' => $run->finished_at?->toIso8601String(),
                'stats' => $run->stats,
                'failures' => $run->failures ?? [],
                'error_message' => $run->error_message,
            ]);

        return Inertia::render('admin/sync/index', [
            'syncRuns' => $syncRuns,
            'filters' => $request->filters(),
            'hasActiveRun' => $this->activeRunExists(),
        ]);
    }

    /**
     * Queue a new sync unless one is already waiting or running.
     */
    public function store(Request $request, SevimaClient $client, AuditLogger $audit): RedirectResponse
    {
        if ($this->activeRunExists()) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'toast.syncAlreadyRunning']);

            return back();
        }

        $syncRun = SyncRun::create([
            'source' => 'sevima',
            'is_demo' => $client->isDemo(),
            'status' => SyncStatus::Queued,
            'triggered_by' => $request->user()->id,
        ]);

        $audit->record('sync.triggered', $syncRun, "#{$syncRun->id}", ['is_demo' => $syncRun->is_demo]);

        SyncSevimaData::dispatch($syncRun);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.syncQueued']);

        return back();
    }

    private function activeRunExists(): bool
    {
        return SyncRun::query()
            ->whereIn('status', [SyncStatus::Queued, SyncStatus::Running])
            ->exists();
    }
}
