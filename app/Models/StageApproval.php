<?php

namespace App\Models;

use App\Enums\ApprovalStage;
use Database\Factories\StageApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A supervisor's formal approval ("ACC") of a stage for one draft version.
 *
 * @property int $id
 * @property int $thesis_id
 * @property int $supervisor_assignment_id
 * @property ApprovalStage $stage
 * @property int $document_version_id
 * @property string|null $notes
 * @property Carbon $approved_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['thesis_id', 'supervisor_assignment_id', 'stage', 'document_version_id', 'notes', 'approved_at', 'revoked_at'])]
class StageApproval extends Model
{
    /** @use HasFactory<StageApprovalFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => ApprovalStage::class,
            'approved_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    /**
     * @return BelongsTo<Thesis, $this>
     */
    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * @return BelongsTo<SupervisorAssignment, $this>
     */
    public function supervisorAssignment(): BelongsTo
    {
        return $this->belongsTo(SupervisorAssignment::class);
    }

    /**
     * @return BelongsTo<DocumentVersion, $this>
     */
    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class);
    }
}
