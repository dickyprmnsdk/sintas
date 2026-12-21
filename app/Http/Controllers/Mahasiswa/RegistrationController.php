<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Actions\Registration\SubmitRegistration;
use App\Enums\ApprovalStage;
use App\Enums\RequirementStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StoreRegistrationRequest;
use App\Models\ActivityPeriod;
use App\Models\DocumentType;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Models\Thesis;
use App\Services\Eligibility\EligibilityChecker;
use App\Services\Supervision\StageApprovalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seminar Proposal and Sidang Akhir pages of a student: open periods of
 * their program, whether both supervisors approved, and their registration.
 */
class RegistrationController extends Controller
{
    public function show(Request $request, StageApprovalStatus $approvals, EligibilityChecker $checker, string $type): Response
    {
        $stage = ApprovalStage::from($type);
        $thesis = $request->user()->student?->activeThesis;
        $now = CarbonImmutable::now();
        $isAvailable = $thesis !== null && in_array($stage, ApprovalStage::periodTypesFor($thesis->studyProgram->level), true);

        $registration = $thesis === null ? null : Registration::query()
            ->where('thesis_id', $thesis->id)
            ->whereHas('activityPeriod', fn ($query) => $query->where('type', $stage))
            ->with(['activityPeriod.documentTypes', 'currentDocuments.documentType', 'schedule.room', 'schedule.result', 'graduationDecision'])
            ->latest('id')
            ->first();

        $requirementStage = match ($stage) {
            ApprovalStage::FinalDefense => RequirementStage::FinalDefense,
            ApprovalStage::Yudisium => RequirementStage::Yudisium,
            default => null,
        };
        $defenseRequirements = $requirementStage !== null && $isAvailable
            ? $checker->check($thesis->student, $requirementStage)
            : null;

        $periods = ! $isAvailable ? collect() : ActivityPeriod::query()
            ->where('study_program_id', $thesis->study_program_id)
            ->where('type', $stage)
            ->where('opens_at', '<=', $now)
            ->where('closes_at', '>=', $now)
            ->with('documentTypes:id,name,description')
            ->orderBy('closes_at')
            ->get();

        return Inertia::render('mahasiswa/registration', [
            'type' => $stage->value,
            'hasThesis' => $thesis?->hasApprovedTitle() ?? false,
            'isAvailable' => $isAvailable,
            'approval' => $thesis === null || ! $isAvailable || $stage === ApprovalStage::Yudisium ? null : $approvals->summary($thesis, $stage),
            'panel' => $thesis === null || ! $isAvailable || ! in_array($stage, ApprovalStage::activities(), true) ? null : $this->panel($thesis, $stage),
            'seminarPassed' => $stage === ApprovalStage::FinalDefense && $isAvailable ? $thesis->hasPassedProposalSeminar() : null,
            'requirements' => $defenseRequirements === null ? null : [
                ...$defenseRequirements->toArray(),
                'met' => $defenseRequirements->passesOptionalRule(),
            ],
            'defenseCompleted' => $stage === ApprovalStage::Yudisium ? ($thesis?->hasCompletedFinalDefense() ?? false) : null,
            'periods' => $periods->map(fn (ActivityPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'closes_at' => $period->closes_at->toIso8601String(),
                'notes' => $period->notes,
                'is_full' => $period->isFull(),
                'document_types' => $period->documentTypes->map(fn (DocumentType $type): array => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'description' => $type->description,
                ])->values(),
            ])->values(),
            'registration' => $registration === null ? null : [
                'id' => $registration->id,
                'status' => $registration->status->value,
                'period' => [
                    'id' => $registration->activityPeriod->id,
                    'name' => $registration->activityPeriod->name,
                    'is_open' => $registration->activityPeriod->isOpen($now),
                    'document_types' => $registration->activityPeriod->documentTypes->map(fn (DocumentType $type): array => [
                        'id' => $type->id,
                        'name' => $type->name,
                        'description' => $type->description,
                    ])->values(),
                ],
                'submitted_at' => $registration->submitted_at->toIso8601String(),
                'verified_at' => $registration->verified_at?->toIso8601String(),
                'verification_notes' => $registration->verification_notes,
                'graduation' => $registration->graduationDecision?->published_at === null ? null : [
                    'decree_number' => $registration->graduationDecision->decree_number,
                    'gpa' => $registration->graduation_gpa,
                    'predicate' => $registration->graduation_predicate?->value,
                    'decided_on' => $registration->graduationDecision->decided_on->toDateString(),
                ],
                'result' => $registration->schedule?->result === null ? null : [
                    'final_score' => $registration->schedule->result->final_score === null ? null : (float) $registration->schedule->result->final_score,
                    'outcome' => $registration->schedule->result->outcome->value,
                    'notes' => $registration->schedule->result->notes,
                ],
                'schedule' => $registration->schedule?->published_at === null ? null : [
                    'starts_at' => $registration->schedule->starts_at->toIso8601String(),
                    'ends_at' => $registration->schedule->ends_at->toIso8601String(),
                    'room' => $registration->schedule->room?->name,
                    'location' => $registration->schedule->room?->location,
                    'meeting_url' => $registration->schedule->meeting_url,
                    'notes' => $registration->schedule->notes,
                ],
                'presentation' => ! in_array($stage, ApprovalStage::activities(), true) ? null : [
                    'name' => $registration->presentation_name,
                    'size' => $registration->presentation_size,
                    'uploaded_at' => $registration->presentation_uploaded_at?->toIso8601String(),
                    'download_url' => $registration->presentation_path === null ? null : route('registrations.presentation.download', $registration, absolute: false),
                    'can_upload' => $request->user()->can('uploadPresentation', $registration),
                ],
                'documents' => $registration->currentDocuments->map(fn (RegistrationDocument $document): array => [
                    'document_type_id' => $document->document_type_id,
                    'document_type' => $document->documentType->name,
                    'original_name' => $document->original_name,
                    'download_url' => route('registrations.documents.download', $document, absolute: false),
                ])->values(),
            ],
            'uploads' => [
                'max_kilobytes' => config('sintesa.uploads.max_kilobytes'),
                'extensions' => config('sintesa.uploads.attachment_extensions'),
                'presentation_extensions' => config('sintesa.uploads.presentation_extensions'),
            ],
        ]);
    }

    public function store(StoreRegistrationRequest $request, ActivityPeriod $activityPeriod, SubmitRegistration $submit): RedirectResponse
    {
        $submit->handle($request->user(), $activityPeriod, $request->documentFiles());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.registrationSubmitted']);

        return back();
    }

    /**
     * The panel of the student's seminar or defense: every seat of the
     * activity (assessing supervisors, then examiners) with the lecturer's
     * name, or null while the seat is not filled yet.
     *
     * @return list<array{role: string, position: int, name: string|null}>
     */
    private function panel(Thesis $thesis, ApprovalStage $stage): array
    {
        $supervisors = $thesis->assessingSupervisorsFor($stage)->with('lecturer:id,name')->get()->keyBy('position');
        $examiners = $thesis->activeExaminersFor($stage)->with('lecturer:id,name')->get()->keyBy('position');
        $seats = [];

        foreach ($stage->assessingSupervisorPositions() as $position) {
            $seats[] = ['role' => 'supervisor', 'position' => $position, 'name' => $supervisors->get($position)?->lecturer->name];
        }

        foreach ($stage->examinerPositions() as $position) {
            $seats[] = ['role' => 'examiner', 'position' => $position, 'name' => $examiners->get($position)?->lecturer->name];
        }

        return $seats;
    }
}
