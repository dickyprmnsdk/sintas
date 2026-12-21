<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Actions\Thesis\SubmitTitle;
use App\Enums\RequirementStage;
use App\Enums\TitleSubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreTitleSubmissionRequest;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\TitleSubmissionOption;
use App\Services\Eligibility\EligibilityChecker;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TitleSubmissionController extends Controller
{
    /**
     * Show the student's title submissions, their decisions, the approved
     * title with its supervisors, and the form when a new submission is allowed.
     */
    public function show(Request $request, EligibilityChecker $checker): Response
    {
        $result = $checker->checkUser($request->user(), RequirementStage::TitleSubmission);

        $thesis = $request->user()->student?->activeThesis?->load([
            'titleSubmissions' => fn ($query) => $query->latest('id')->with('options'),
            'activeSupervisorAssignments.lecturer:id,name',
        ]);

        $submissions = $thesis === null ? collect() : $thesis->titleSubmissions;
        $hasPending = $submissions->contains(fn (TitleSubmission $submission): bool => $submission->status === TitleSubmissionStatus::Submitted);
        $isApproved = $thesis?->hasApprovedTitle() ?? false;
        $closedThesis = $thesis !== null ? null : Thesis::query()
            ->where('student_id', $request->user()->student?->id)
            ->whereNotNull('closed_at')
            ->latest('closed_at')
            ->first();

        return Inertia::render('mahasiswa/title-submission', [
            'canSubmit' => $result->isEligible() && ! $hasPending && ! $isApproved,
            'isEligible' => $result->isEligible(),
            'eligibility' => $result->toArray(),
            'optionCount' => StoreTitleSubmissionRequest::optionCount(),
            'thesis' => $thesis === null ? null : [
                'title' => $thesis->title,
                'title_approved_at' => $thesis->title_approved_at?->toIso8601String(),
                'period' => [
                    'status' => $thesis->supervisionPeriodStatus(CarbonImmutable::now())?->value,
                    'deadline' => $thesis->supervisionDeadline()?->toIso8601String(),
                    'extension_deadline' => $thesis->extensionDeadline()?->toIso8601String(),
                ],
                'supervisors' => $thesis->activeSupervisorAssignments->map(fn (SupervisorAssignment $assignment): array => [
                    'position' => $assignment->position,
                    'name' => $assignment->lecturer->name,
                ])->values(),
            ],
            'closedThesis' => $closedThesis === null ? null : [
                'title' => $closedThesis->title,
                'closed_at' => $closedThesis->closed_at?->toIso8601String(),
                'reason' => $closedThesis->close_reason,
            ],
            'submissions' => $submissions->map(fn (TitleSubmission $submission): array => [
                'id' => $submission->id,
                'options' => $submission->options->map(fn (TitleSubmissionOption $option): array => $option->toPayload())->values(),
                'selected_option_id' => $submission->selected_option_id,
                'status' => $submission->status->value,
                'submitted_at' => $submission->submitted_at->toIso8601String(),
                'decided_at' => $submission->decided_at?->toIso8601String(),
                'decision_notes' => $submission->decision_notes,
            ])->values(),
        ]);
    }

    /**
     * Submit the alternative titles. Eligibility is authorized again on the server.
     */
    public function store(StoreTitleSubmissionRequest $request, SubmitTitle $submitTitle): RedirectResponse
    {
        $submitTitle->handle($request->user(), $request->titleOptions());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.titleSubmitted']);

        return to_route('mahasiswa.title.show');
    }
}
