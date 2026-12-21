<?php

namespace App\Http\Controllers\Prodi;

use App\Actions\Thesis\AssignExaminers;
use App\Enums\ApprovalStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\AssignExaminersRequest;
use App\Models\ExaminerAssignment;
use App\Models\Lecturer;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Services\Scheduling\ExaminerWorkload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penetapan Penguji: the Kaprodi assigns the examiners of students whose
 * proposal-seminar (S1) or final-defense registration was verified (K06),
 * before the Sekprodi schedules it: examiner 1 for a proposal seminar,
 * examiner 1 and 2 for a final defense.
 */
class ExaminerAssignmentController extends Controller
{
    public function index(ListingRequest $request, ExaminerWorkload $workload): Response
    {
        $search = $request->search();
        $programIds = $request->user()->managedProgramIds(Role::Kaprodi);

        $theses = Thesis::query()
            ->active()
            ->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds))
            ->has('openActivityRegistrations')
            ->with([
                'student:id,nim,name',
                'studyProgram:id,name,level',
                'activeSupervisorAssignments.lecturer:id,name',
                'openActivityRegistrations.activityPeriod:id,type',
                'examinerAssignments' => fn ($query) => $query->with('lecturer:id,name')->latest('assigned_at'),
            ])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($query) => $query
                    ->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"))))
            ->latest('title_approved_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Thesis $thesis): array => $this->present($thesis));

        $semester = $workload->semester();
        $semesterCounts = $workload->counts();

        return Inertia::render('prodi/examiner-assignments/index', [
            'theses' => $theses,
            'filters' => $request->filters(),
            'workload' => [
                'quota' => $semester === null ? null : $workload->quota(),
                'semester' => $semester?->name,
            ],
            'lecturers' => Lecturer::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Lecturer $lecturer): array => [
                    'id' => $lecturer->id,
                    'name' => $lecturer->name,
                    'semester_examinations_count' => $semesterCounts[$lecturer->id] ?? 0,
                ]),
        ]);
    }

    /**
     * Assign or replace examiner 1 and 2 of the activity that is open now.
     */
    public function store(AssignExaminersRequest $request, Thesis $thesis, AssignExaminers $assign): RedirectResponse
    {
        $stage = $thesis->examinerStage();

        if ($stage === null) {
            throw ValidationException::withMessages(['examiner_1_id' => __('validation.custom.examiners_need_registration')]);
        }

        $assign->handle($thesis, $stage, $request->user(), $request->lecturerIdsByPosition(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.examinersAssigned']);

        return back();
    }

    /**
     * A thesis row showing the examiners of its open activity.
     *
     * @return array<string, mixed>
     */
    private function present(Thesis $thesis): array
    {
        /** @var ApprovalStage $stage */
        $stage = $thesis->examinerStage();
        $assignments = $thesis->examinerAssignments->filter(fn (ExaminerAssignment $assignment): bool => $assignment->stage === $stage
            && in_array($assignment->position, $stage->examinerPositions(), true));

        return [
            'id' => $thesis->id,
            'stage' => $stage->value,
            'examiner_positions' => $stage->examinerPositions(),
            'title' => $thesis->title,
            'student' => [
                'nim' => $thesis->student->nim,
                'name' => $thesis->student->name,
                'study_program' => $thesis->studyProgram->level->value.' '.$thesis->studyProgram->name,
            ],
            'supervisors' => $thesis->activeSupervisorAssignments
                ->map(fn (SupervisorAssignment $assignment): array => [
                    'position' => $assignment->position,
                    'assesses' => in_array($assignment->position, $stage->assessingSupervisorPositions(), true),
                    'lecturer_id' => $assignment->lecturer_id,
                    'name' => $assignment->lecturer->name,
                ])
                ->values(),
            'examiners' => $assignments
                ->whereNull('ended_at')
                ->mapWithKeys(fn (ExaminerAssignment $assignment): array => [
                    $assignment->position => ['lecturer_id' => $assignment->lecturer_id, 'name' => $assignment->lecturer->name, 'decree_number' => $assignment->decree_number],
                ]),
            'history' => $assignments
                ->whereNotNull('ended_at')
                ->map(fn (ExaminerAssignment $assignment): array => [
                    'position' => $assignment->position,
                    'name' => $assignment->lecturer->name,
                    'ended_at' => $assignment->ended_at?->toIso8601String(),
                    'end_reason' => $assignment->end_reason,
                ])
                ->values(),
        ];
    }
}
