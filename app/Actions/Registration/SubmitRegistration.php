<?php

namespace App\Actions\Registration;

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\ActivityPeriod;
use App\Models\Registration;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Eligibility\EligibilityChecker;
use App\Services\Supervision\StageApprovalStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * A student registers for a seminar/defense period, or resubmits after the
 * Sekprodi asked for fixes. Every gate is checked again on the server inside
 * a lock, so a closed period or missing approval cannot be bypassed.
 */
class SubmitRegistration
{
    public function __construct(
        private readonly StageApprovalStatus $approvals,
        private readonly AuditLogger $audit,
        private readonly EligibilityChecker $eligibility,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files  document type id => file
     *
     * @throws ValidationException when a gate is not met
     */
    public function handle(User $user, ActivityPeriod $period, array $files): Registration
    {
        return DB::transaction(function () use ($user, $period, $files): Registration {
            $locked = ActivityPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            $thesis = $this->thesisOf($user);

            $this->ensureCanRegister($locked, $thesis);

            $existing = Registration::query()
                ->where('activity_period_id', $locked->id)
                ->where('thesis_id', $thesis->id)
                ->first();

            if ($existing !== null && $existing->status !== RegistrationStatus::RevisionRequested) {
                throw ValidationException::withMessages(['registration' => __('validation.custom.registration_exists')]);
            }

            if ($existing === null) {
                $this->ensureNoOtherActiveRegistration($locked, $thesis);

                if ($locked->isFull()) {
                    throw ValidationException::withMessages(['registration' => __('validation.custom.period_full')]);
                }
            }

            $required = $locked->documentTypes()->pluck('document_types.id')->map(fn ($id): int => (int) $id)->all();
            $missing = array_diff($required, $existing === null ? [] : $existing->currentDocuments()->pluck('document_type_id')->map(fn ($id): int => (int) $id)->all(), array_keys($files));

            if ($missing !== []) {
                throw ValidationException::withMessages(['files' => __('validation.custom.registration_documents_missing')]);
            }

            $registration = $existing ?? new Registration(['activity_period_id' => $locked->id, 'thesis_id' => $thesis->id]);
            $registration->fill([
                'status' => RegistrationStatus::Submitted,
                'submitted_at' => CarbonImmutable::now(),
                'verified_by' => null,
                'verified_at' => null,
            ])->save();

            foreach ($files as $documentTypeId => $file) {
                if (! in_array($documentTypeId, $required, true)) {
                    continue;
                }

                $registration->currentDocuments()->where('document_type_id', $documentTypeId)->update(['replaced_at' => CarbonImmutable::now()]);

                $registration->documents()->create([
                    'document_type_id' => $documentTypeId,
                    'file_path' => $file->store("registrations/{$registration->id}", 'local'),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => (string) $file->getMimeType(),
                    'size' => (int) $file->getSize(),
                ]);
            }

            $student = $thesis->student;

            $this->audit->record($existing === null ? 'registration.submitted' : 'registration.resubmitted', $registration, "{$student->nim} · {$student->name}", [
                'period' => $locked->name,
                'type' => $locked->type->value,
                'documents' => array_keys($files),
            ], $user);

            Notification::send(
                User::query()->whereHas('programScopes', fn ($query) => $query
                    ->where('role', Role::Sekprodi)
                    ->where('study_program_id', $locked->study_program_id))->get(),
                new ActivityNotification('registrationSubmitted', [
                    'student' => $student->name,
                    'period' => $locked->name,
                ], route('prodi.registrations.index', absolute: false)),
            );

            return $registration;
        });
    }

    private function thesisOf(User $user): Thesis
    {
        $thesis = $user->student?->activeThesis;

        if ($thesis === null || ! $thesis->hasApprovedTitle()) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.registration_needs_title')]);
        }

        return $thesis;
    }

    private function ensureCanRegister(ActivityPeriod $period, Thesis $thesis): void
    {
        if ($period->study_program_id !== $thesis->study_program_id) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.period_other_program')]);
        }

        if (! $period->isOpen(CarbonImmutable::now())) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.period_closed')]);
        }

        if ($period->type === ApprovalStage::Yudisium) {
            if (! $thesis->hasCompletedFinalDefense()) {
                throw ValidationException::withMessages(['registration' => __('validation.custom.yudisium_needs_defense')]);
            }

            if (! $this->eligibility->check($thesis->student, RequirementStage::Yudisium)->passesOptionalRule()) {
                throw ValidationException::withMessages(['registration' => __('validation.custom.yudisium_requirements')]);
            }
        } elseif ($period->type === ApprovalStage::FinalDefense && ! $thesis->hasPassedProposalSeminar()) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.final_defense_needs_seminar')]);
        } elseif ($period->type === ApprovalStage::FinalDefense && ! $this->eligibility->check($thesis->student, RequirementStage::FinalDefense)->passesOptionalRule()) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.final_defense_requirements')]);
        } elseif (! $this->approvals->isComplete($thesis, $period->type)) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.registration_needs_approval')]);
        }
    }

    /**
     * A thesis takes part in one period of a kind at a time. A rejected
     * registration, or a seminar/defense finalized as failed, lets the
     * student register again in a later period.
     */
    private function ensureNoOtherActiveRegistration(ActivityPeriod $period, Thesis $thesis): void
    {
        $active = Registration::query()
            ->where('thesis_id', $thesis->id)
            ->whereIn('status', [RegistrationStatus::Submitted, RegistrationStatus::RevisionRequested, RegistrationStatus::Verified])
            ->whereHas('activityPeriod', fn ($query) => $query->where('type', $period->type))
            ->whereDoesntHave('schedule.result', fn ($query) => $query->where('outcome', ExaminationOutcome::Failed))
            ->exists();

        if ($active) {
            throw ValidationException::withMessages(['registration' => __('validation.custom.registration_active_elsewhere')]);
        }
    }
}
