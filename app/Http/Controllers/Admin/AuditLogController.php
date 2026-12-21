<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * List audit entries, newest first. The log is read-only.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $entries = AuditLog::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('action', 'like', "%{$search}%")
                ->orWhere('actor_name', 'like', "%{$search}%")
                ->orWhere('subject_label', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (AuditLog $entry): array => [
                'id' => $entry->id,
                'created_at' => $entry->created_at->toIso8601String(),
                'actor' => $entry->actor_name,
                'action' => $entry->action,
                'subject_type' => $entry->subject_type === null ? null : Str::snake(class_basename($entry->subject_type)),
                'subject_label' => $entry->subject_label,
                'properties' => $entry->properties ?? [],
                'ip_address' => $entry->ip_address,
            ]);

        return Inertia::render('admin/audit-logs/index', [
            'entries' => $entries,
            'filters' => $request->filters(),
        ]);
    }
}
