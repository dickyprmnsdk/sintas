<?php

namespace App\Models;

use App\Enums\WorkflowStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A record going through a workflow, and where it currently stands.
 *
 * @property int $id
 * @property int $workflow_id
 * @property string $subject_type
 * @property int $subject_id
 * @property int|null $current_step_id
 * @property WorkflowStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workflow $workflow
 * @property-read WorkflowStep|null $currentStep
 * @property-read Collection<int, WorkflowApprovalLog> $logs
 */
#[Fillable(['workflow_id', 'subject_type', 'subject_id', 'current_step_id', 'status'])]
class WorkflowApproval extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WorkflowStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    /**
     * @return BelongsTo<WorkflowStep, $this>
     */
    public function currentStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'current_step_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<WorkflowApprovalLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(WorkflowApprovalLog::class)->orderBy('id');
    }
}
