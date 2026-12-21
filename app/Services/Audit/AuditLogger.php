<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records who did what to which record. Callers pass only the facts needed
 * to reconstruct a decision; message contents, file contents, and passwords
 * must never be passed in properties.
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * Unsaved changes of a model as "from" and "to" values. Call before save().
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function changesOf(Model $model): array
    {
        $changes = [];

        foreach (array_keys($model->getDirty()) as $field) {
            $changes[$field] = [
                'from' => $model->getRawOriginal($field),
                'to' => $model->getAttributes()[$field],
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(string $action, ?Model $subject = null, ?string $subjectLabel = null, array $properties = [], ?User $actor = null): AuditLog
    {
        $actor ??= $this->request->user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $this->request->ip(),
            'created_at' => CarbonImmutable::now(),
        ]);
    }
}
