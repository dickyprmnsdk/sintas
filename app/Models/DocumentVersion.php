<?php

namespace App\Models;

use Database\Factories\DocumentVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One uploaded version of a thesis document, stored on the private disk.
 *
 * @property int $id
 * @property int $document_id
 * @property int $version
 * @property string $file_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property string|null $presentation_path
 * @property string|null $presentation_name
 * @property int|null $presentation_size
 * @property string|null $notes
 * @property int|null $uploaded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['document_id', 'version', 'file_path', 'original_name', 'mime_type', 'size', 'presentation_path', 'presentation_name', 'presentation_size', 'notes', 'uploaded_by'])]
class DocumentVersion extends Model
{
    /** @use HasFactory<DocumentVersionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'size' => 'integer',
            'presentation_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * @return HasMany<DraftReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(DraftReview::class);
    }

    /**
     * Only the newest version of each document; older versions are history.
     *
     * @param  Builder<DocumentVersion>  $query
     */
    public function scopeLatestOfItsDocument(Builder $query): void
    {
        $query->whereRaw('document_versions.version = (select max(newer.version) from document_versions as newer where newer.document_id = document_versions.document_id)');
    }

    /**
     * Versions no active supervisor of the given assignments has reviewed yet.
     *
     * @param  Builder<DocumentVersion>  $query
     * @param  list<int>  $assignmentIds
     */
    public function scopeUnreviewedBy(Builder $query, array $assignmentIds): void
    {
        $query->whereDoesntHave('reviews', fn ($reviews) => $reviews->whereIn('supervisor_assignment_id', $assignmentIds));
    }
}
