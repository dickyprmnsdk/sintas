<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\StoreRubricRequest;
use App\Models\RubricComponent;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\StudyProgram;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rubrik Penilaian: versioned assessment rubrics. Saving always creates a
 * new version, so results keep the rubric they were assessed with.
 */
class RubricController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);

        $rubrics = RubricVersion::query()
            ->with(['components', 'studyProgram:id,name,level'])
            ->when($programIds !== null, fn ($query) => $query->where(fn ($query) => $query
                ->whereIn('study_program_id', $programIds)
                ->orWhereNull('study_program_id')))
            ->orderBy('type')
            ->orderByRaw('study_program_id is null')
            ->orderByDesc('version')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (RubricVersion $rubric): array => [
                'id' => $rubric->id,
                'type' => $rubric->type->value,
                'study_program_id' => $rubric->study_program_id,
                'study_program' => $rubric->studyProgram === null ? null : $rubric->studyProgram->level->value.' '.$rubric->studyProgram->name,
                'version' => $rubric->version,
                'passing_score' => (float) $rubric->passing_score,
                'notes' => $rubric->notes,
                'is_used' => Schedule::query()->where('rubric_version_id', $rubric->id)->exists(),
                'components' => $rubric->components->map(fn (RubricComponent $component): array => [
                    'name' => $component->name,
                    'weight' => (float) $component->weight,
                ])->values(),
                'created_at' => $rubric->created_at?->toIso8601String(),
            ]);

        return Inertia::render('prodi/rubrics/index', [
            'rubrics' => $rubrics,
            'filters' => $request->filters(),
            'canWriteGeneral' => $programIds === null,
            'studyPrograms' => StudyProgram::query()
                ->when($programIds !== null, fn ($query) => $query->whereKey($programIds))
                ->orderBy('level')
                ->orderBy('name')
                ->get()
                ->map(fn (StudyProgram $program): array => ['id' => $program->id, 'name' => $program->level->value.' '.$program->name]),
            'types' => array_map(fn (ApprovalStage $stage): string => $stage->value, ApprovalStage::activities()),
        ]);
    }

    public function store(StoreRubricRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit): void {
            $type = ApprovalStage::from($request->validated('type'));
            $programId = $request->validated('study_program_id');

            $latest = RubricVersion::query()
                ->where('type', $type)
                ->where('study_program_id', $programId)
                ->lockForUpdate()
                ->max('version');

            $rubric = RubricVersion::query()->create([
                'type' => $type,
                'study_program_id' => $programId,
                'version' => ((int) $latest) + 1,
                'passing_score' => $request->validated('passing_score'),
                'notes' => $request->validated('notes'),
                'created_by' => $request->user()->id,
            ]);

            foreach ($request->components() as $index => $component) {
                $rubric->components()->create([
                    'name' => $component['name'],
                    'weight' => $component['weight'],
                    'sort_order' => $index + 1,
                ]);
            }

            $audit->record('rubric.created', $rubric, "{$type->value} v{$rubric->version}", [
                'study_program_id' => $programId,
                'passing_score' => $rubric->passing_score,
                'components' => $request->components(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.rubricCreated']);

        return back();
    }

    /**
     * Delete a version no schedule was assessed with.
     */
    public function destroy(RubricVersion $rubric, AuditLogger $audit): RedirectResponse
    {
        $programIds = request()->user()->managedProgramIds(Role::Sekprodi);

        abort_unless($programIds === null || ($rubric->study_program_id !== null && in_array($rubric->study_program_id, $programIds, true)), 403);

        if (Schedule::query()->where('rubric_version_id', $rubric->id)->exists()) {
            throw ValidationException::withMessages(['ids' => __('validation.custom.rubric_in_use')]);
        }

        $audit->record('rubric.deleted', $rubric, "{$rubric->type->value} v{$rubric->version}");
        $rubric->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.rubricDeleted']);

        return back();
    }
}
