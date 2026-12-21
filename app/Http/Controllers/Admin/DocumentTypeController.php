<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDestroyDocumentTypesRequest;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Admin\StoreDocumentTypeRequest;
use App\Models\DocumentType;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manajemen Dokumen: the kinds of documents students hand in.
 */
class DocumentTypeController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $documentTypes = DocumentType::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (DocumentType $documentType): array => [
                'id' => $documentType->id,
                'name' => $documentType->name,
                'description' => $documentType->description,
                'is_active' => $documentType->is_active,
            ]);

        return Inertia::render('admin/document-types/index', [
            'documentTypes' => $documentTypes,
            'filters' => $request->filters(),
        ]);
    }

    public function store(StoreDocumentTypeRequest $request, AuditLogger $audit): RedirectResponse
    {
        $documentType = DocumentType::query()->create($request->validated());

        $audit->record('document_type.created', $documentType, $documentType->name, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.documentTypeCreated']);

        return back();
    }

    public function update(StoreDocumentTypeRequest $request, DocumentType $documentType, AuditLogger $audit): RedirectResponse
    {
        $documentType->fill($request->validated());

        $changes = $audit->changesOf($documentType);
        $documentType->save();

        $audit->record('document_type.updated', $documentType, $documentType->name, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.documentTypeUpdated']);

        return back();
    }

    public function destroy(DocumentType $documentType, AuditLogger $audit): RedirectResponse
    {
        $this->delete($documentType, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.documentTypeDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyDocumentTypesRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(fn () => DocumentType::query()->whereKey($request->ids())->get()
            ->each(fn (DocumentType $documentType) => $this->delete($documentType, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.documentTypesDeleted']);

        return back();
    }

    private function delete(DocumentType $documentType, AuditLogger $audit): void
    {
        $audit->record('document_type.deleted', $documentType, $documentType->name);

        $documentType->delete();
    }
}
