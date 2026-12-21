<?php

namespace App\Models;

use Database\Factories\TitleSubmissionOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One of the alternative titles proposed in a submission.
 *
 * @property int $id
 * @property int $title_submission_id
 * @property int $position
 * @property string $title
 * @property string $summary
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title_submission_id', 'position', 'title', 'summary'])]
class TitleSubmissionOption extends Model
{
    /** @use HasFactory<TitleSubmissionOptionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TitleSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(TitleSubmission::class, 'title_submission_id');
    }

    /**
     * @return array{id: int, position: int, title: string, summary: string}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'title' => $this->title,
            'summary' => $this->summary,
        ];
    }
}
