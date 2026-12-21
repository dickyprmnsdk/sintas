<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyAcademicPeriodsRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreAcademicPeriodRequest;
use App\Http\Requests\Admin\UpdateAcademicPeriodRequest;
use App\Models\AcademicPeriod;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    /**
     * List academic periods, newest first; creating and editing happen in a dialog.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $academicPeriods = AcademicPeriod::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderByDesc('starts_on')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (AcademicPeriod $period): array => [
                'id' => $period->id,
                'code' => $period->code,
                'name' => $period->name,
                'starts_on' => $period->starts_on->toDateString(),
                'ends_on' => $period->ends_on->toDateString(),
                'is_active' => $period->is_active,
                'is_deletable' => ! $period->is_active,
            ]);

        return Inertia::render('admin/academic-periods/index', [
            'academicPeriods' => $academicPeriods,
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Store a new academic period.
     */
    public function store(StoreAcademicPeriodRequest $request, AuditLogger $audit): RedirectResponse
    {
        $period = AcademicPeriod::create($request->validated());
        $audit->record('academic_period.created', $period, $period->name, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.academicPeriodCreated']);

        return back();
    }

    /**
     * Update an academic period.
     */
    public function update(UpdateAcademicPeriodRequest $request, AcademicPeriod $academicPeriod, AuditLogger $audit): RedirectResponse
    {
        $academicPeriod->fill($request->validated());
        $changes = $audit->changesOf($academicPeriod);
        $academicPeriod->save();

        $audit->record('academic_period.updated', $academicPeriod, $academicPeriod->name, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.academicPeriodUpdated']);

        return back();
    }

    /**
     * Make the period the single active academic period.
     */
    public function activate(AcademicPeriod $academicPeriod, AuditLogger $audit): RedirectResponse
    {
        $academicPeriod->activate();
        $audit->record('academic_period.activated', $academicPeriod, $academicPeriod->name);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.academicPeriodActivated', 'params' => ['name' => $academicPeriod->name]]);

        return back();
    }

    /**
     * Delete a period that is not the active one.
     */
    public function destroy(AcademicPeriod $academicPeriod, AuditLogger $audit): RedirectResponse
    {
        $this->ensureDeletable([$academicPeriod]);
        $this->delete($academicPeriod, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.academicPeriodDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyAcademicPeriodsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $periods = AcademicPeriod::query()->whereKey($request->ids())->get();

        $this->ensureDeletable($periods->all());

        DB::transaction(fn () => $periods->each(fn (AcademicPeriod $period) => $this->delete($period, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.academicPeriodsDeleted']);

        return back();
    }

    /**
     * @param  array<int, AcademicPeriod>  $periods
     */
    private function ensureDeletable(array $periods): void
    {
        foreach ($periods as $period) {
            if ($period->is_active) {
                throw ValidationException::withMessages([
                    'ids' => __('validation.custom.academic_period_active', ['name' => $period->name]),
                ]);
            }
        }
    }

    private function delete(AcademicPeriod $period, AuditLogger $audit): void
    {
        $audit->record('academic_period.deleted', $period, $period->name, ['code' => $period->code]);

        $period->delete();
    }
}
