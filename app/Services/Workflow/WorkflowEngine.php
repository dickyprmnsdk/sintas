<?php

namespace App\Services\Workflow;

use App\Enums\ApprovalType;
use App\Enums\WorkflowStatus;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowApproval;
use App\Models\WorkflowStep;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Runs records through the steps of their workflow. A step of type "any"
 * moves on after one approval, "all" after every approver approved; one
 * rejection ends the flow. Only the current step's approvers may act.
 */
class WorkflowEngine
{
    /**
     * Start the active workflow of the record's alias, or return null when
     * no active workflow with steps exists for it.
     */
    public function start(Model $subject, string $alias): ?WorkflowApproval
    {
        $workflow = Workflow::query()
            ->where('subject', $alias)
            ->where('is_active', true)
            ->whereHas('steps')
            ->latest('id')
            ->first();

        if ($workflow === null) {
            return null;
        }

        return $workflow->approvals()->create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'current_step_id' => $workflow->steps->first()?->id,
            'status' => WorkflowStatus::Pending,
        ]);
    }

    /**
     * @throws AuthorizationException when the user is not an approver of the current step or already acted
     */
    public function approve(WorkflowApproval $approval, User $user, ?string $notes = null): WorkflowApproval
    {
        return $this->act($approval, $user, 'approve', $notes);
    }

    /**
     * @throws AuthorizationException when the user is not an approver of the current step or already acted
     */
    public function reject(WorkflowApproval $approval, User $user, ?string $notes = null): WorkflowApproval
    {
        return $this->act($approval, $user, 'reject', $notes);
    }

    private function act(WorkflowApproval $approval, User $user, string $action, ?string $notes): WorkflowApproval
    {
        return DB::transaction(function () use ($approval, $user, $action, $notes): WorkflowApproval {
            $locked = WorkflowApproval::query()->whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== WorkflowStatus::Pending || $locked->currentStep === null) {
                throw ValidationException::withMessages(['approval' => __('validation.custom.workflow_finished')]);
            }

            $step = $locked->currentStep;

            $isApprover = $step->approvers()->whereKey($user->id)->exists();
            $hasActed = $locked->logs()->where('workflow_step_id', $step->id)->where('user_id', $user->id)->exists();

            if (! $isApprover || $hasActed) {
                throw new AuthorizationException;
            }

            $locked->logs()->create([
                'workflow_step_id' => $step->id,
                'user_id' => $user->id,
                'action' => $action,
                'notes' => $notes,
            ]);

            if ($action === 'reject') {
                $locked->update(['status' => WorkflowStatus::Rejected]);

                return $locked;
            }

            if ($this->isStepComplete($locked, $step)) {
                $next = $locked->workflow->steps()->where('order', '>', $step->order)->first();

                $locked->update($next === null
                    ? ['status' => WorkflowStatus::Approved, 'current_step_id' => null]
                    : ['current_step_id' => $next->id]);
            }

            return $locked;
        });
    }

    private function isStepComplete(WorkflowApproval $approval, WorkflowStep $step): bool
    {
        if ($step->approval_type === ApprovalType::Any) {
            return true;
        }

        $approved = $approval->logs()->where('workflow_step_id', $step->id)->where('action', 'approve')->pluck('user_id');

        return $step->approvers()->whereKeyNot($approved)->doesntExist();
    }
}
