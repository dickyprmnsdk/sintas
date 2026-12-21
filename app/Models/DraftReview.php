<?php

namespace App\Models;

use App\Enums\DraftReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A supervisor's verdict on one draft version.
 *
 * @property int $id
 * @property int $document_version_id
 * @property int $supervisor_assignment_id
 * @property DraftReviewStatus $status
 * @property string|null $notes
 * @property Carbon $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['document_version_id', 'supervisor_assignment_id', 'status', 'notes', 'reviewed_at'])]
class DraftReview extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DraftReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DocumentVersion, $this>
     */
    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class);
    }

    /**
     * @return BelongsTo<SupervisorAssignment, $this>
     */
    public function supervisorAssignment(): BelongsTo
    {
        return $this->belongsTo(SupervisorAssignment::class);
    }
}
