<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\DecideRegistrationRequest;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikasi Pendaftaran: the Sekprodi checks registrations of their
 * programs and verifies them, asks for fixes, or rejects them.
 */
class RegistrationController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $status = $request->validate([
            'status' => ['nullable', Rule::enum(RegistrationStatus::class)],
        ])['status'] ?? RegistrationStatus::Submitted->value;
        $programIds = $request->user()->managedProgramIds(Role::Sekprodi);

        $registrations = Registration::query()
            ->with(['activityPeriod.studyProgram:id,name,level', 'thesis.student:id,nim,name', 'currentDocuments.documentType:id,name', 'verifier:id,name'])
            ->whereHas('activityPeriod', fn ($query) => $query->when($programIds !== null, fn ($query) => $query->whereIn('study_program_id', $programIds)))
            ->where('status', $status)
            ->when($search !== '', fn ($query) => $query->whereHas('thesis.student', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%")))
            ->oldest('submitted_at')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Registration $registration): array => [
                'id' => $registration->id,
                'status' => $registration->status->value,
                'type' => $registration->activityPeriod->type->value,
                'period' => $registration->activityPeriod->name,
                'study_program' => $registration->activityPeriod->studyProgram->level->value.' '.$registration->activityPeriod->studyProgram->name,
                'student' => [
                    'name' => $registration->thesis->student->name,
                    'nim' => $registration->thesis->student->nim,
                ],
                'thesis_title' => $registration->thesis->title,
                'submitted_at' => $registration->submitted_at->toIso8601String(),
                'verified_at' => $registration->verified_at?->toIso8601String(),
                'verified_by' => $registration->verifier?->name,
                'verification_notes' => $registration->verification_notes,
                'documents' => $registration->currentDocuments->map(fn (RegistrationDocument $document): array => [
                    'document_type' => $document->documentType->name,
                    'original_name' => $document->original_name,
                    'download_url' => route('registrations.documents.download', $document, absolute: false),
                ])->values(),
            ]);

        return Inertia::render('prodi/registrations/index', [
            'registrations' => $registrations,
            'filters' => [...$request->filters(), 'status' => $status],
            'statuses' => array_column(RegistrationStatus::cases(), 'value'),
        ]);
    }

    public function decide(DecideRegistrationRequest $request, Registration $registration, AuditLogger $audit): RedirectResponse
    {
        $decision = $request->decision();

        DB::transaction(function () use ($request, $registration, $decision, $audit): void {
            $locked = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            abort_unless($locked->status === RegistrationStatus::Submitted, 409);

            $locked->update([
                'status' => $decision,
                'verified_by' => $request->user()->id,
                'verified_at' => CarbonImmutable::now(),
                'verification_notes' => $request->validated('notes'),
            ]);

            $student = $locked->thesis->student;

            $audit->record('registration.decided', $locked, "{$student->nim} · {$student->name}", [
                'decision' => $decision->value,
                'period' => $locked->activityPeriod->name,
                'notes' => $request->validated('notes'),
            ]);

            $page = $locked->activityPeriod->type->studentRoute();

            $student->user?->notify(new ActivityNotification("registrationDecided.{$decision->value}", [
                'period' => $locked->activityPeriod->name,
            ], route($page, absolute: false)));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "toast.registrationDecision.{$decision->value}"]);

        return back();
    }
}
