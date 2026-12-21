<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A graduation decree (SK kelulusan) covering the verified registrations of
 * a yudisium period.
 *
 * @property int $id
 * @property int $activity_period_id
 * @property string $decree_number
 * @property Carbon $decided_on
 * @property string|null $notes
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ActivityPeriod $activityPeriod
 * @property-read Collection<int, Registration> $registrations
 */
#[Fillable(['activity_period_id', 'decree_number', 'decided_on', 'notes', 'published_at', 'created_by'])]
class GraduationDecision extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decided_on' => 'date',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ActivityPeriod, $this>
     */
    public function activityPeriod(): BelongsTo
    {
        return $this->belongsTo(ActivityPeriod::class);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}
