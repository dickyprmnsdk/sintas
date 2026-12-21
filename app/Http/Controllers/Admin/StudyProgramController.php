<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EducationLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyStudyProgramsRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreStudyProgramRequest;
use App\Http\Requests\Admin\UpdateStudyProgramRequest;
use App\Models\StudyProgram;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StudyProgramController extends Controller
{
    /**
     * List study programs; creating and editing happen in a dialog on this page.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $studyPrograms = StudyProgram::query()
            ->withCount(['students', 'lecturers', 'userScopes'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('code', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->orderBy('level')
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (StudyProgram $studyProgram): array => [
                'id' => $studyProgram->id,
                'code' => $studyProgram->code,
                'name' => $studyProgram->name,
                'level' => $studyProgram->level->value,
                'students_count' => $studyProgram->students_count,
                'lecturers_count' => $studyProgram->lecturers_count,
                'is_in_use' => $studyProgram->students_count + $studyProgram->lecturers_count + $studyProgram->user_scopes_count > 0,
            ]);

        return Inertia::render('admin/study-programs/index', [
            'studyPrograms' => $studyPrograms,
            'filters' => $request->filters(),
            'levels' => array_column(EducationLevel::cases(), 'value'),
        ]);
    }

    /**
     * Store a new study program.
     */
    public function store(StoreStudyProgramRequest $request, AuditLogger $audit): RedirectResponse
    {
        $studyProgram = StudyProgram::create($request->validated());
        $audit->record('study_program.created', $studyProgram, $this->label($studyProgram), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.studyProgramCreated']);

        return back();
    }

    /**
     * Update a study program.
     */
    public function update(UpdateStudyProgramRequest $request, StudyProgram $studyProgram, AuditLogger $audit): RedirectResponse
    {
        $studyProgram->fill($request->validated());
        $changes = $audit->changesOf($studyProgram);
        $studyProgram->save();

        $audit->record('study_program.updated', $studyProgram, $this->label($studyProgram), $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.studyProgramUpdated']);

        return back();
    }

    /**
     * Delete the selected study programs, skipping any that are still in use.
     */
    public function destroyMany(BulkDestroyStudyProgramsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $ids = $request->ids();

        $deletedCount = DB::transaction(function () use ($ids, $audit): int {
            $deletable = StudyProgram::query()
                ->whereKey($ids)
                ->whereDoesntHave('students')
                ->whereDoesntHave('lecturers')
                ->whereDoesntHave('userScopes')
                ->get();

            foreach ($deletable as $studyProgram) {
                $audit->record('study_program.deleted', $studyProgram, $this->label($studyProgram), ['bulk' => true]);
            }

            return StudyProgram::query()->whereKey($deletable->modelKeys())->delete();
        });

        $skippedCount = count($ids) - $deletedCount;

        Inertia::flash('toast', $skippedCount === 0
            ? ['type' => 'success', 'message' => 'toast.studyProgramsDeleted', 'params' => ['count' => $deletedCount]]
            : ['type' => 'warning', 'message' => 'toast.studyProgramsPartiallyDeleted', 'params' => ['count' => $deletedCount, 'skipped' => $skippedCount]]);

        return back();
    }

    /**
     * Delete a study program that has no students, lecturers, or assigned officials.
     */
    public function destroy(StudyProgram $studyProgram, AuditLogger $audit): RedirectResponse
    {
        $isInUse = $studyProgram->students()->exists()
            || $studyProgram->lecturers()->exists()
            || $studyProgram->userScopes()->exists();

        if ($isInUse) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'toast.studyProgramInUse']);

            return back();
        }

        DB::transaction(function () use ($studyProgram, $audit): void {
            $audit->record('study_program.deleted', $studyProgram, $this->label($studyProgram));
            $studyProgram->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.studyProgramDeleted']);

        return back();
    }

    private function label(StudyProgram $studyProgram): string
    {
        return "{$studyProgram->code} · {$studyProgram->level->value} {$studyProgram->name}";
    }
}
