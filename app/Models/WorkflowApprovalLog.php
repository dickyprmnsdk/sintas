<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One approve or reject action on a workflow step.
 *
 * @property int $id
 * @property int $workflow_approval_id
 * @property int $workflow_step_id
 * @property int $user_id
 * @property string $action approve|reject
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['workflow_approval_id', 'workflow_step_id', 'user_id', 'action', 'notes'])]
class WorkflowApprovalLog extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
