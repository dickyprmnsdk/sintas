<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\SupervisorAssignment;
use Inertia\Inertia;
use Inertia\Response;

class SupervisionController extends Controller
{
    /**
     * List the students the signed-in lecturer currently supervises.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $lecturerId = $request->user()->lecturer?->id;

        $assignments = SupervisorAssignment::query()
            ->active()
            ->where('lecturer_id', $lecturerId ?? 0)
            ->whereHas('thesis', fn ($query) => $query->active())
            ->with([
                'thesis.student:id,nim,name',
                'thesis.studyProgram:id,name,level',
                'thesis.activeSupervisorAssignments.lecturer:id,name',
            ])
            ->when($search !== '', fn ($query) => $query->whereHas('thesis', fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('student', fn ($query) => $query
                    ->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"))))
            ->latest('assigned_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (SupervisorAssignment $assignment): array => [
                'id' => $assignment->id,
                'position' => $assignment->position,
                'assigned_at' => $assignment->assigned_at->toIso8601String(),
                'title' => $assignment->thesis->title,
                'student' => [
                    'nim' => $assignment->thesis->student->nim,
                    'name' => $assignment->thesis->student->name,
                    'study_program' => $assignment->thesis->studyProgram->level->value.' '.$assignment->thesis->studyProgram->name,
                ],
                'co_supervisor' => $assignment->thesis->activeSupervisorAssignments
                    ->first(fn (SupervisorAssignment $other): bool => $other->id !== $assignment->id)
                    ?->lecturer->name,
            ]);

        return Inertia::render('dosen/supervisions/index', [
            'assignments' => $assignments,
            'filters' => $request->filters(),
            'isLinked' => $lecturerId !== null,
        ]);
    }
}
