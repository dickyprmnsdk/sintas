<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\ExaminationOutcome;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Assessment;
use App\Models\ExaminationResult;
use App\Models\Lecturer;
use App\Models\Schedule;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hasil Seminar/Sidang: the panel scores in Penilaian, and once every panel
 * member has scored, the Sekprodi sees the score report (each score, the
 * average, and the rubric's recommendation) and declares the outcome. The
 * final score is the panel average; the scanned minutes are optional.
 */
class ExaminationResultController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $state = $request->validate([
            'state' => ['nullable', Rule::in(['pending', 'finalized'])],
        ])['state'] ?? 'pending';
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);

        $schedules = Schedule::query()
            ->whereNotNull('published_at')
            ->whereHas('registration.activityPeriod', fn ($query) => $query->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds)))
            ->when($state === 'pending', fn ($query) => $query->doesntHave('result'))
            ->when($state === 'finalized', fn ($query) => $query->has('result'))
            ->when($search !== '', fn ($query) => $query->whereHas('registration.thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->with([
                'registration.activityPeriod',
                'registration.thesis.student:id,nim,name',
                'registration.thesis.activeSupervisorAssignments',
                'registration.thesis.activeExaminerAssignments',
                'rubricVersion',
                'assessments',
                'result.finalizer:id,name',
            ])
            ->oldest('starts_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Schedule $schedule): array => $this->present($schedule));

        return Inertia::render('prodi/examination-results/index', [
            'schedules' => $schedules,
            'filters' => [...$request->filters(), 'state' => $state],
            'outcomes' => array_column(ExaminationOutcome::cases(), 'value'),
        ]);
    }

    public function finalize(Request $request, Schedule $schedule, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->managesProgram(Role::Sekprodi, $schedule->registration->activityPeriod->study_program_id), 403);

        $data = $request->validate([
            'outcome' => ['required', Rule::enum(ExaminationOutcome::class)],
            'notes' => [Rule::requiredIf(fn (): bool => $request->input('outcome') !== ExaminationOutcome::Passed->value), 'nullable', 'string', 'max:2000'],
            'minutes' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.config('sintesa.uploads.max_kilobytes')],
        ], [
            'notes.required' => __('validation.custom.result_notes_required'),
        ], [
            'minutes' => __('validation.attributes.minutes'),
        ]);

        if ($schedule->starts_at->isFuture()) {
            throw ValidationException::withMessages(['outcome' => __('validation.custom.result_before_schedule')]);
        }

        if (! $schedule->hasCompleteAssessments()) {
            throw ValidationException::withMessages(['outcome' => __('validation.custom.result_needs_scores')]);
        }

        DB::transaction(function () use ($request, $schedule, $data, $audit): void {
            $locked = Schedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->result()->exists(), 409);

            $minutes = $request->file('minutes');

            $result = $locked->result()->create([
                'rubric_version_id' => $locked->rubric_version_id,
                'final_score' => $locked->averageAssessmentScore(),
                'outcome' => $data['outcome'],
                'notes' => $data['notes'] ?? null,
                'minutes_path' => $minutes?->store("examination-results/{$locked->id}", 'local'),
                'minutes_original_name' => $minutes?->getClientOriginalName(),
                'finalized_by' => $request->user()->id,
                'finalized_at' => CarbonImmutable::now(),
            ]);

            $student = $locked->registration->thesis->student;

            $audit->record('examination.finalized', $result, "{$student->nim} · {$student->name}", [
                'type' => $locked->registration->activityPeriod->type->value,
                'final_score' => $result->final_score,
                'outcome' => $result->outcome->value,
                'notes' => $result->notes,
            ]);

            $page = $locked->registration->activityPeriod->type->studentRoute();

            $student->user?->notify(new ActivityNotification("examinationFinalized.{$result->outcome->value}", [
                'type' => $locked->registration->activityPeriod->type->value,
            ], route($page, absolute: false)));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.examinationFinalized']);

        return back();
    }

    /**
     * Download the scanned minutes (berita acara) of a result.
     */
    public function minutes(Request $request, Schedule $schedule): StreamedResponse
    {
        abort_unless($request->user()->managesProgram(Role::Sekprodi, $schedule->registration->activityPeriod->study_program_id), 403);

        $result = $schedule->result;
        abort_if($result?->minutes_path === null, 404);

        return Storage::disk('local')->download($result->minutes_path, $result->minutes_original_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Schedule $schedule): array
    {
        $assessments = $schedule->assessments->keyBy('lecturer_id');
        $names = Lecturer::query()->whereKey(array_column($schedule->assessors(), 'lecturer_id'))->pluck('name', 'id');

        $assessors = array_map(fn (array $assessor): array => [
            'role' => $assessor['role'],
            'position' => $assessor['position'],
            'name' => $names[$assessor['lecturer_id']] ?? '',
            'total_score' => ($assessment = $assessments->get($assessor['lecturer_id'])) instanceof Assessment ? (float) $assessment->total_score : null,
        ], $schedule->assessors());

        $scores = array_values(array_filter(array_column($assessors, 'total_score'), fn ($score): bool => $score !== null));
        $isComplete = $assessors !== [] && count($scores) === count($assessors);
        $finalScore = $scores === [] ? null : round(array_sum($scores) / count($scores), 2);
        $passingScore = $schedule->rubricVersion === null ? null : (float) $schedule->rubricVersion->passing_score;
        /** @var ExaminationResult|null $result */
        $result = $schedule->result;

        return [
            'id' => $schedule->id,
            'type' => $schedule->registration->activityPeriod->type->value,
            'student' => [
                'name' => $schedule->registration->thesis->student->name,
                'nim' => $schedule->registration->thesis->student->nim,
            ],
            'starts_at' => $schedule->starts_at->toIso8601String(),
            'assessors' => $assessors,
            'is_complete' => $isComplete,
            'final_score' => $finalScore,
            'passing_score' => $passingScore,
            'recommendation' => $isComplete && $passingScore !== null
                ? ($finalScore >= $passingScore ? ExaminationOutcome::Passed->value : ExaminationOutcome::Failed->value)
                : null,
            'has_started' => ! $schedule->starts_at->isFuture(),
            'result' => $result === null ? null : [
                'final_score' => $result->final_score === null ? null : (float) $result->final_score,
                'minutes_url' => $result->minutes_path === null ? null : route('prodi.examination-results.minutes', $schedule, absolute: false),
                'outcome' => $result->outcome->value,
                'notes' => $result->notes,
                'finalized_by' => $result->finalizer?->name,
                'finalized_at' => $result->finalized_at->toIso8601String(),
            ],
        ];
    }
}
