<?php

namespace App\Models;

use App\Enums\TitleSubmissionStatus;
use Database\Factories\TitleSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The alternative titles a student proposes at once, and the Kaprodi's
 * decision on them. Approving picks one option as the thesis title.
 *
 * @property int $id
 * @property int $thesis_id
 * @property TitleSubmissionStatus $status
 * @property int|null $selected_option_id
 * @property Carbon $submitted_at
 * @property array<string, mixed> $eligibility
 * @property int|null $requirement_rule_version_id
 * @property int|null $academic_snapshot_id
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TitleSubmissionOption> $options
 * @property-read TitleSubmissionOption|null $selectedOption
 */
#[Fillable(['thesis_id', 'status', 'selected_option_id', 'submitted_at', 'eligibility', 'requirement_rule_version_id', 'academic_snapshot_id', 'decided_by', 'decided_at', 'decision_notes'])]
class TitleSubmission extends Model
{
    /** @use HasFactory<TitleSubmissionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TitleSubmissionStatus::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'eligibility' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Thesis, $this>
     */
    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return HasMany<TitleSubmissionOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(TitleSubmissionOption::class)->orderBy('position');
    }

    /**
     * @return BelongsTo<TitleSubmissionOption, $this>
     */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(TitleSubmissionOption::class, 'selected_option_id');
    }
}
