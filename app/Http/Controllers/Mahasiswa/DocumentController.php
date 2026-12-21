<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dokumen Saya: every draft version the student uploaded in supervision,
 * newest first, with how each supervisor reviewed it. A draft sent by
 * mistake can be withdrawn while it is the newest, unreviewed version.
 */
class DocumentController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $thesis = $request->user()->student?->activeThesis;

        $documents = DocumentVersion::query()
            ->whereHas('document', fn ($query) => $query->where('thesis_id', $thesis->id ?? 0))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('original_name', 'like', "%{$search}%")
                ->orWhereHas('document', fn ($query) => $query->where('topic', 'like', "%{$search}%"))))
            ->with(['document.thesis.student', 'reviews.supervisorAssignment:id,position'])
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (DocumentVersion $version): array => [
                'id' => $version->id,
                'stage' => $version->document->stage->value,
                'topic' => $version->document->topic,
                'version' => $version->version,
                'file_name' => $version->original_name,
                'size' => $version->size,
                'uploaded_at' => $version->created_at?->toIso8601String(),
                'download_url' => route('supervision.files.document', $version, absolute: false),
                'presentation_name' => $version->presentation_name,
                'presentation_url' => $version->presentation_path === null ? null : route('supervision.files.presentation', $version, absolute: false),
                'can_delete' => $request->user()->can('delete', $version),
                'reviews' => $version->reviews
                    ->sortBy(fn (DraftReview $review): int => $review->supervisorAssignment->position)
                    ->map(fn (DraftReview $review): array => [
                        'position' => $review->supervisorAssignment->position,
                        'status' => $review->status->value,
                    ])
                    ->values(),
            ]);

        return Inertia::render('mahasiswa/documents/index', [
            'documents' => $documents,
            'filters' => $request->filters(),
            'hasThesis' => $thesis !== null,
        ]);
    }
}
