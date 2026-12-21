<?php

namespace App\Http\Controllers\Prodi;

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\AssignSupervisorsRequest;
use App\Models\Lecturer;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Services\Supervision\SupervisorWorkload;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SupervisorAssignmentController extends Controller
{
    /**
     * List active theses with an approved title in the Kaprodi's programs,
     * with their current supervisors and assignment history.
     */
    public function index(ListingRequest $request, SupervisorWorkload $workload): Response
    {
        $search = $request->search();
        $programIds = $request->user()->programScopes()->where('role', Role::Kaprodi)->pluck('study_program_id');

        $theses = Thesis::query()
            ->active()
            ->whereNotNull('title_approved_at')
            ->whereIn('study_program_id', $programIds)
            ->with([
                'student:id,nim,name',
                'studyProgram:id,name,level',
                'supervisorAssignments' => fn ($query) => $query->with(['lecturer:id,name'])->latest('assigned_at'),
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($query) => $query
                    ->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"))))
            ->latest('title_approved_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Thesis $thesis): array => [
                'id' => $thesis->id,
                'title' => $thesis->title,
                'student' => [
                    'nim' => $thesis->student->nim,
                    'name' => $thesis->student->name,
                    'study_program' => $thesis->studyProgram->level->value.' '.$thesis->studyProgram->name,
                ],
                'supervisors' => $thesis->supervisorAssignments
                    ->whereNull('ended_at')
                    ->mapWithKeys(fn (SupervisorAssignment $assignment): array => [
                        $assignment->position => ['lecturer_id' => $assignment->lecturer_id, 'name' => $assignment->lecturer->name, 'decree_number' => $assignment->decree_number],
                    ]),
                'history' => $thesis->supervisorAssignments
                    ->whereNotNull('ended_at')
                    ->map(fn (SupervisorAssignment $assignment): array => [
                        'position' => $assignment->position,
                        'name' => $assignment->lecturer->name,
                        'assigned_at' => $assignment->assigned_at->toIso8601String(),
                        'ended_at' => $assignment->ended_at?->toIso8601String(),
                        'end_reason' => $assignment->end_reason,
                    ])
                    ->values(),
            ]);

        /** Current number of supervisions per lecturer, to help balance workload. */
        $activeSupervisionCounts = $workload->counts();

        return Inertia::render('prodi/supervisor-assignments/index', [
            'theses' => $theses,
            'filters' => $request->filters(),
            'quota' => $workload->quota(),
            'lecturers' => Lecturer::query()
                ->with('studyProgram:id,name,level')
                ->orderBy('name')
                ->get()
                ->map(fn (Lecturer $lecturer): array => [
                    'id' => $lecturer->id,
                    'name' => $lecturer->name,
                    'study_program' => $lecturer->studyProgram === null ? null : $lecturer->studyProgram->level->value.' '.$lecturer->studyProgram->name,
                    'active_supervisions_count' => $activeSupervisionCounts[$lecturer->id] ?? 0,
                ]),
        ]);
    }

    /**
     * Assign or replace supervisor 1 and 2.
     */
    public function store(AssignSupervisorsRequest $request, Thesis $thesis, AssignSupervisors $assignSupervisors): RedirectResponse
    {
        $assignSupervisors->handle($thesis, $request->user(), $request->lecturerIdsByPosition(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.supervisorsAssigned']);

        return back();
    }
}
