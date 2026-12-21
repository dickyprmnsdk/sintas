<?php

namespace App\Http\Controllers\Supervision;

use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\StoreDraftRequest;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Message;
use App\Services\Audit\AuditLogger;
use App\Services\Supervision\ConversationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;
use Throwable;

class DraftController extends Controller
{
    /**
     * Upload a new version of a draft (stage + chapter/topic), optionally
     * with presentation slides. The version number increases per document;
     * earlier versions are kept.
     */
    public function store(StoreDraftRequest $request, Conversation $conversation, ConversationManager $conversations): RedirectResponse
    {
        $path = $this->draftFile($request)->store("theses/{$conversation->thesis_id}/drafts", 'local');

        if ($path === false) {
            throw new RuntimeException('The draft could not be stored.');
        }

        $presentation = $request->file('presentation');
        $presentationPath = $presentation instanceof UploadedFile
            ? $presentation->store("theses/{$conversation->thesis_id}/drafts", 'local')
            : null;

        if ($presentationPath === false) {
            Storage::disk('local')->delete($path);

            throw new RuntimeException('The presentation could not be stored.');
        }

        try {
            $this->recordVersion($request, $conversation, $conversations, $path, $presentationPath);
        } catch (Throwable $exception) {
            /* Do not leave orphaned files when the database write fails. */
            Storage::disk('local')->delete(array_filter([$path, $presentationPath]));

            throw $exception;
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.draftUploaded']);

        return back();
    }

    /**
     * Withdraw a draft sent by mistake, with its chat message and file. The
     * remaining versions keep their numbers. The audit log records the
     * deletion, never the file.
     */
    public function destroy(DocumentVersion $documentVersion, AuditLogger $audit): RedirectResponse
    {
        $filePaths = DB::transaction(function () use ($documentVersion, $audit): array {
            Document::query()->whereKey($documentVersion->document_id)->lockForUpdate()->first();

            Gate::authorize('delete', $documentVersion);

            $document = $documentVersion->document;

            $audit->record('draft.deleted', $documentVersion, "{$document->stage->value} · {$document->topic} · v{$documentVersion->version}", [
                'thesis_id' => $document->thesis_id,
            ]);

            Message::query()
                ->where('document_version_id', $documentVersion->id)
                ->where('type', MessageType::Draft)
                ->delete();

            $documentVersion->delete();

            if (! $document->versions()->exists()) {
                $document->delete();
            }

            return array_values(array_filter([$documentVersion->file_path, $documentVersion->presentation_path]));
        });

        Storage::disk('local')->delete($filePaths);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.draftDeleted']);

        return back();
    }

    /**
     * The validated draft upload (validation guarantees a single file).
     */
    private function draftFile(StoreDraftRequest $request): UploadedFile
    {
        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw new RuntimeException('Expected a single draft file.');
        }

        return $file;
    }

    private function recordVersion(StoreDraftRequest $request, Conversation $conversation, ConversationManager $conversations, string $path, ?string $presentationPath): void
    {
        $file = $this->draftFile($request);
        $presentation = $request->file('presentation');

        DB::transaction(function () use ($request, $conversation, $conversations, $file, $path, $presentation, $presentationPath): void {
            $document = Document::query()->firstOrCreate([
                'thesis_id' => $conversation->thesis_id,
                'stage' => $request->validated('stage'),
                'topic' => $request->validated('topic'),
            ]);

            Document::query()->whereKey($document->id)->lockForUpdate()->first();

            $version = $document->versions()->create([
                'version' => ((int) $document->versions()->max('version')) + 1,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'presentation_path' => $presentationPath,
                'presentation_name' => $presentation instanceof UploadedFile ? $presentation->getClientOriginalName() : null,
                'presentation_size' => $presentation instanceof UploadedFile ? (int) $presentation->getSize() : null,
                'notes' => $request->validated('notes'),
                'uploaded_by' => $request->user()->id,
            ]);

            $conversations->post($conversation, $request->user(), [
                'type' => MessageType::Draft,
                'body' => $request->validated('notes'),
                'document_version_id' => $version->id,
            ]);
        });
    }
}
