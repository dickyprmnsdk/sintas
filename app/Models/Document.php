<?php

namespace App\Models;

use App\Enums\DocumentStage;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A thesis document identified by stage and topic, e.g. "Proposal – Bab 2".
 *
 * @property int $id
 * @property int $thesis_id
 * @property DocumentStage $stage
 * @property string $topic
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['thesis_id', 'stage', 'topic'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => DocumentStage::class,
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
     * @return HasMany<DocumentVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }
}
