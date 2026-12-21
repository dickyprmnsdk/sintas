<?php

namespace App\Policies;

use App\Enums\Feature;
use App\Enums\Role;
use App\Models\Thesis;
use App\Models\User;

class ThesisPolicy
{
    /**
     * Supervisors are assigned by a Kaprodi of the thesis's program, once
     * the title is approved and while the thesis is active.
     */
    public function assignSupervisors(User $user, Thesis $thesis): bool
    {
        return $user->can(Feature::SupervisorAssignments->permission('assign'))
            && $thesis->active_student_id !== null
            && $thesis->hasApprovedTitle()
            && $user->actsForStudyProgram(Role::Kaprodi, $thesis->study_program_id);
    }
}
