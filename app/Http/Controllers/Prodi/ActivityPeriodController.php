<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\StoreActivityPeriodRequest;
use App\Models\ActivityPeriod;
use App\Models\DocumentType;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Periode Seminar/Sidang: registration windows the Sekprodi opens per study
 * program, with the documents students must upload (K05).
 */
class ActivityPeriodController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);
        $now = CarbonImmutable::now();

        $periods = ActivityPeriod::query()
            ->with(['studyProgram:id,name,level', 'documentTypes:id,name'])
            ->withCount('registrations')
            ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds))
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->latest('opens_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (ActivityPeriod $period): array => [
                'id' => $period->id,
                'study_program_id' => $period->study_program_id,
                'study_program' => $period->studyProgram->level->value.' '.$period->studyProgram->name,
                'type' => $period->type->value,
                'name' => $period->name,
                'opens_at' => $period->opens_at->toIso8601String(),
                'closes_at' => $period->closes_at->toIso8601String(),
                'quota' => $period->quota,
                'notes' => $period->notes,
                'is_open' => $period->isOpen($now),
                'registrations_count' => (int) $period->getAttribute('registrations_count'),
                'document_type_ids' => $period->documentTypes->pluck('id')->values(),
                'document_types' => $period->documentTypes->pluck('name')->values(),
            ]);

        return Inertia::render('prodi/activity-periods/index', [
            'periods' => $periods,
            'filters' => $request->filters(),
            'studyPrograms' => StudyProgram::query()
                ->when($programIds !== null, fn ($query) => $query->whereKey($programIds))
                ->orderBy('level')
                ->orderBy('name')
                ->get()
                ->map(fn (StudyProgram $program): array => [
                    'id' => $program->id,
                    'name' => $program->level->value.' '.$program->name,
                    'types' => array_map(fn (ApprovalStage $stage): string => $stage->value, ApprovalStage::periodTypesFor($program->level)),
                ]),
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreActivityPeriodRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit): void {
            $period = ActivityPeriod::query()->create([...$request->periodData(), 'created_by' => $request->user()->id]);
            $period->documentTypes()->sync($request->documentTypeIds());

            $audit->record('activity_period.created', $period, $period->name, [
                ...$request->periodData(),
                'document_type_ids' => $request->documentTypeIds(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.activityPeriodCreated']);

        return back();
    }

    /**
     * Update a period. Its program and type stay once students registered.
     */
    public function update(StoreActivityPeriodRequest $request, ActivityPeriod $activityPeriod, AuditLogger $audit): RedirectResponse
    {
        $this->ensureManaged($request->user(), $activityPeriod);

        $hasRegistrations = $activityPeriod->registrations()->exists();
        $data = $hasRegistrations
            ? collect($request->periodData())->except(['study_program_id', 'type'])->all()
            : $request->periodData();

        DB::transaction(function () use ($request, $activityPeriod, $audit, $data, $hasRegistrations): void {
            $activityPeriod->fill($data);
            $changes = $audit->changesOf($activityPeriod);
            $activityPeriod->save();

            if (! $hasRegistrations) {
                $activityPeriod->documentTypes()->sync($request->documentTypeIds());
            }

            $audit->record('activity_period.updated', $activityPeriod, $activityPeriod->name, $changes);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.activityPeriodUpdated']);

        return back();
    }

    /**
     * Delete a period nobody registered for.
     */
    public function destroy(ActivityPeriod $activityPeriod, AuditLogger $audit): RedirectResponse
    {
        $this->ensureManaged(request()->user(), $activityPeriod);

        if ($activityPeriod->registrations()->exists()) {
            throw ValidationException::withMessages(['ids' => __('validation.custom.activity_period_in_use', ['name' => $activityPeriod->name])]);
        }

        $audit->record('activity_period.deleted', $activityPeriod, $activityPeriod->name);
        $activityPeriod->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.activityPeriodDeleted']);

        return back();
    }

    private function ensureManaged(?User $user, ActivityPeriod $period): void
    {
        abort_unless($user?->managesProgram(Role::Sekprodi, $period->study_program_id), 403);
    }
}
