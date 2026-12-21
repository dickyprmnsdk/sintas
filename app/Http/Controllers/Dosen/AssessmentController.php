<?php

namespace App\Http\Controllers\Dosen;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Dosen\StoreAssessmentRequest;
use App\Models\Assessment;
use App\Models\AssessmentItem;
use App\Models\RubricComponent;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penilaian: a panel member scores the seminar or defense they examine. The
 * schedule's rubric is fixed when it is first opened for scoring, and scores
 * can be changed until the Sekprodi finalizes the result. When the last
 * panel member scores, the Sekprodi is notified that the report is complete.
 */
class AssessmentController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $lecturerId = $request->user()->lecturer->id ?? 0;

        $schedules = Schedule::query()
            ->whereNotNull('published_at')
            ->involvingLecturer($lecturerId)
            ->when($search !== '', fn ($query) => $query->whereHas('registration.thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->with([
                'registration.activityPeriod',
                'registration.thesis.student:id,nim,name',
                'registration.thesis.activeSupervisorAssignments',
                'registration.thesis.activeExaminerAssignments',
                'rubricVersion.components',
                'assessments' => fn ($query) => $query->where('lecturer_id', $lecturerId)->with('items'),
                'result',
            ])
            ->latest('starts_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(function (Schedule $schedule) use ($lecturerId): array {
                $assessor = collect($schedule->assessors())->firstWhere('lecturer_id', $lecturerId);
                $rubric = $schedule->rubricVersion ?? RubricVersion::current(
                    $schedule->registration->activityPeriod->type,
                    $schedule->registration->activityPeriod->study_program_id,
                );
                $mine = $schedule->assessments->first();

                return [
                    'id' => $schedule->id,
                    'type' => $schedule->registration->activityPeriod->type->value,
                    'student' => [
                        'name' => $schedule->registration->thesis->student->name,
                        'nim' => $schedule->registration->thesis->student->nim,
                    ],
                    'thesis_title' => $schedule->registration->thesis->title,
                    'starts_at' => $schedule->starts_at->toIso8601String(),
                    'has_started' => ! $schedule->starts_at->isFuture(),
                    'is_assessor' => $assessor !== null,
                    'role' => $assessor === null ? null : ['kind' => $assessor['role'], 'position' => $assessor['position']],
                    'is_finalized' => $schedule->result !== null,
                    'rubric' => $rubric === null ? null : [
                        'version' => $rubric->version,
                        'passing_score' => (float) $rubric->passing_score,
                        'components' => $rubric->components->map(fn (RubricComponent $component): array => [
                            'id' => $component->id,
                            'name' => $component->name,
                            'weight' => (float) $component->weight,
                        ])->values(),
                    ],
                    'assessment' => $mine === null ? null : [
                        'total_score' => (float) $mine->total_score,
                        'notes' => $mine->notes,
                        'submitted_at' => $mine->submitted_at->toIso8601String(),
                        'scores' => $mine->items->mapWithKeys(fn (AssessmentItem $item): array => [$item->rubric_component_id => (float) $item->score]),
                    ],
                ];
            });

        return Inertia::render('dosen/assessments/index', [
            'schedules' => $schedules,
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Save the lecturer's scores. The total is the weighted sum of the
     * component scores.
     */
    public function store(StoreAssessmentRequest $request, Schedule $schedule, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $schedule, $audit): void {
            $locked = Schedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->result()->exists(), 409);

            $wasComplete = $locked->hasCompleteAssessments();

            $rubric = $locked->rubricVersion()->with('components')->firstOrFail();
            $assessor = $request->assessor();
            $scores = $request->scores();

            $total = $rubric->components->sum(fn (RubricComponent $component): float => ($scores[$component->id] ?? 0) * (float) $component->weight / 100);

            $assessment = Assessment::query()->updateOrCreate(
                ['schedule_id' => $locked->id, 'lecturer_id' => $assessor['lecturer_id'] ?? 0],
                [
                    'role' => $assessor['role'] ?? '',
                    'position' => $assessor['position'] ?? 0,
                    'rubric_version_id' => $rubric->id,
                    'total_score' => round($total, 2),
                    'notes' => $request->validated('notes'),
                    'submitted_at' => CarbonImmutable::now(),
                ],
            );

            foreach ($scores as $componentId => $score) {
                $assessment->items()->updateOrCreate(['rubric_component_id' => $componentId], ['score' => $score]);
            }

            $student = $locked->registration->thesis->student;

            $audit->record('assessment.submitted', $assessment, "{$student->nim} · {$student->name}", [
                'total_score' => $assessment->total_score,
                'role' => $assessment->role,
                'position' => $assessment->position,
            ]);

            if (! $wasComplete && $locked->hasCompleteAssessments()) {
                $this->notifySekprodi($locked);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.assessmentSaved']);

        return back();
    }

    /**
     * The score report is complete: tell the program's Sekprodi that the
     * outcome can be decided.
     */
    private function notifySekprodi(Schedule $schedule): void
    {
        $registration = $schedule->registration;
        $sekprodi = User::query()
            ->role(Role::Sekprodi->value)
            ->whereHas('programScopes', fn ($query) => $query
                ->where('role', Role::Sekprodi->value)
                ->where('study_program_id', $registration->activityPeriod->study_program_id))
            ->get();

        Notification::send($sekprodi, new ActivityNotification('assessmentsComplete', [
            'student' => $registration->thesis->student->name,
            'type' => $registration->activityPeriod->type->value,
        ], route('prodi.examination-results.index', absolute: false)));
    }
}
