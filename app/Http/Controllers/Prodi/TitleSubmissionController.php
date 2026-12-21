<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\Role;
use App\Enums\TitleSubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\DecideTitleSubmissionRequest;
use App\Models\TitleSubmission;
use App\Models\TitleSubmissionOption;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TitleSubmissionController extends Controller
{
    /**
     * List title submissions in the programs the Kaprodi leads, pending first.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $status = $request->validate([
            'status' => ['nullable', Rule::enum(TitleSubmissionStatus::class)],
        ])['status'] ?? TitleSubmissionStatus::Submitted->value;

        $programIds = $request->user()->programScopes()->where('role', Role::Kaprodi)->pluck('study_program_id');

        $submissions = TitleSubmission::query()
            ->with([
                'thesis.student:id,nim,name',
                'thesis.studyProgram:id,name,level',
                'options',
                'thesis.titleSubmissions' => fn ($query) => $query->latest('id')->with('options'),
                'decider:id,name',
            ])
            ->whereHas('thesis', fn ($query) => $query->whereIn('study_program_id', $programIds))
            ->where('status', $status)
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('options', fn ($query) => $query->where('title', 'like', "%{$search}%"))
                ->orWhereHas('thesis.student', fn ($query) => $query
                    ->where('nim', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"))))
            ->oldest('submitted_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (TitleSubmission $submission): array => [
                'id' => $submission->id,
                'options' => $submission->options->map(fn (TitleSubmissionOption $option): array => $option->toPayload())->values(),
                'selected_option_id' => $submission->selected_option_id,
                'status' => $submission->status->value,
                'submitted_at' => $submission->submitted_at->toIso8601String(),
                'decided_at' => $submission->decided_at?->toIso8601String(),
                'decided_by' => $submission->decider?->name,
                'decision_notes' => $submission->decision_notes,
                'eligibility' => $submission->eligibility,
                'student' => [
                    'nim' => $submission->thesis->student->nim,
                    'name' => $submission->thesis->student->name,
                    'study_program' => $submission->thesis->studyProgram->level->value.' '.$submission->thesis->studyProgram->name,
                ],
                'history' => $submission->thesis->titleSubmissions
                    ->reject(fn (TitleSubmission $previous): bool => $previous->is($submission))
                    ->map(fn (TitleSubmission $previous): array => [
                        'id' => $previous->id,
                        'titles' => $previous->options->pluck('title')->values(),
                        'selected_option_id' => $previous->selected_option_id,
                        'chosen_title' => $previous->options->firstWhere('id', $previous->selected_option_id)?->title,
                        'status' => $previous->status->value,
                        'submitted_at' => $previous->submitted_at->toIso8601String(),
                        'decision_notes' => $previous->decision_notes,
                    ])
                    ->values(),
            ]);

        return Inertia::render('prodi/title-submissions/index', [
            'submissions' => $submissions,
            'filters' => [...$request->filters(), 'status' => $status],
            'statuses' => array_column(TitleSubmissionStatus::cases(), 'value'),
        ]);
    }

    /**
     * Record the Kaprodi's decision. Approving picks one of the proposed
     * titles and sets it as the thesis title.
     */
    public function decide(DecideTitleSubmissionRequest $request, TitleSubmission $titleSubmission, AuditLogger $audit): RedirectResponse
    {
        $decision = $request->decision();

        DB::transaction(function () use ($request, $titleSubmission, $decision, $audit): void {
            $locked = TitleSubmission::query()->whereKey($titleSubmission->id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->status === TitleSubmissionStatus::Submitted, 409);

            $now = CarbonImmutable::now();

            $chosen = $request->chosenOptionId() === null ? null : $locked->options()->findOrFail($request->chosenOptionId());

            $locked->update([
                'status' => $decision,
                'selected_option_id' => $chosen?->id,
                'decided_by' => $request->user()->id,
                'decided_at' => $now,
                'decision_notes' => $request->validated('notes'),
            ]);

            if ($chosen !== null) {
                $locked->thesis->update([
                    'title' => $chosen->title,
                    'title_approved_at' => $now,
                ]);
            }

            $student = $locked->thesis->student;

            $audit->record('title.decided', $locked, "{$student->nim} · {$student->name}", [
                'decision' => $decision->value,
                'chosen_title' => $chosen?->title,
                'notes' => $request->validated('notes'),
            ]);

            $student->user?->notify(new ActivityNotification("titleDecided.{$decision->value}", [
                'title' => (string) $chosen?->title,
            ], route('mahasiswa.title.show', absolute: false)));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "toast.titleDecision.{$decision->value}"]);

        return back();
    }
}
