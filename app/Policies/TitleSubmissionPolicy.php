<?php

namespace App\Policies;

use App\Enums\Feature;
use App\Enums\Role;
use App\Enums\TitleSubmissionStatus;
use App\Models\TitleSubmission;
use App\Models\User;

class TitleSubmissionPolicy
{
    /**
     * A Kaprodi decides a title once, only within the programs they lead.
     */
    public function decide(User $user, TitleSubmission $titleSubmission): bool
    {
        return $user->can(Feature::TitleApprovals->permission('decide'))
            && $titleSubmission->status === TitleSubmissionStatus::Submitted
            && $user->actsForStudyProgram(Role::Kaprodi, $titleSubmission->thesis->study_program_id);
    }
}
