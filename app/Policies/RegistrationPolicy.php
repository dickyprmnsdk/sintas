<?php

namespace App\Policies;

use App\Enums\ApprovalStage;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Registration;
use App\Models\User;

/**
 * Presentation slides of a proposal seminar or final defense: the student
 * sends them once the registration is verified, until the result is
 * finalized; the panel and the program's Sekprodi and Kaprodi download them.
 */
class RegistrationPolicy
{
    public function uploadPresentation(User $user, Registration $registration): bool
    {
        $thesis = $registration->thesis;

        return $thesis->student->user_id === $user->id
            && $thesis->active_student_id !== null
            && in_array($registration->activityPeriod->type, ApprovalStage::activities(), true)
            && $registration->status === RegistrationStatus::Verified
            && $registration->schedule?->result === null;
    }

    public function downloadPresentation(User $user, Registration $registration): bool
    {
        if ($registration->presentation_path === null) {
            return false;
        }

        $thesis = $registration->thesis;
        $programId = $registration->activityPeriod->study_program_id;

        if ($thesis->student->user_id === $user->id || $user->hasRole(Role::Admin->value)) {
            return true;
        }

        if ($user->managesProgram(Role::Sekprodi, $programId) || $user->managesProgram(Role::Kaprodi, $programId)) {
            return true;
        }

        return $user->lecturer !== null
            && in_array($user->lecturer->id, $thesis->participantLecturerIds($registration->activityPeriod->type), true);
    }
}
