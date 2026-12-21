<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SequenceReset;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyNumberingSequencesRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreNumberingSequenceRequest;
use App\Models\NumberingSequence;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Nomor Urut: document number formats and their counters.
 */
class NumberingSequenceController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $today = CarbonImmutable::now();

        $sequences = NumberingSequence::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('module', 'like', "%{$search}%")
                ->orWhere('prefix', 'like', "%{$search}%")))
            ->orderBy('module')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (NumberingSequence $sequence): array => [
                'id' => $sequence->id,
                'module' => $sequence->module,
                'prefix' => $sequence->prefix,
                'format' => $sequence->format,
                'next_number' => $sequence->next_number,
                'increment' => $sequence->increment,
                'padding' => $sequence->padding,
                'reset_type' => $sequence->reset_type->value,
                'preview' => $sequence->preview($today),
            ]);

        return Inertia::render('admin/sequences/index', [
            'sequences' => $sequences,
            'filters' => $request->filters(),
            'resetTypes' => array_column(SequenceReset::cases(), 'value'),
        ]);
    }

    public function store(StoreNumberingSequenceRequest $request, AuditLogger $audit): RedirectResponse
    {
        $sequence = NumberingSequence::query()->create($request->validated());

        $audit->record('sequence.created', $sequence, $sequence->module, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.sequenceCreated']);

        return back();
    }

    public function update(StoreNumberingSequenceRequest $request, NumberingSequence $sequence, AuditLogger $audit): RedirectResponse
    {
        $sequence->fill($request->validated());

        $changes = $audit->changesOf($sequence);
        $sequence->save();

        $audit->record('sequence.updated', $sequence, $sequence->module, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.sequenceUpdated']);

        return back();
    }

    public function destroy(NumberingSequence $sequence, AuditLogger $audit): RedirectResponse
    {
        $this->delete($sequence, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.sequenceDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyNumberingSequencesRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(fn () => NumberingSequence::query()->whereKey($request->ids())->get()
            ->each(fn (NumberingSequence $sequence) => $this->delete($sequence, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.sequencesDeleted']);

        return back();
    }

    private function delete(NumberingSequence $sequence, AuditLogger $audit): void
    {
        $audit->record('sequence.deleted', $sequence, $sequence->module, [
            'format' => $sequence->format,
            'next_number' => $sequence->next_number,
        ]);

        $sequence->delete();
    }
}
