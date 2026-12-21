<?php

namespace App\Http\Controllers\Supervision;

use App\Http\Controllers\Controller;
use App\Models\DocumentVersion;
use App\Models\Message;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private file downloads. Files are never publicly reachable; every
 * download is authorized against the conversation or the thesis.
 */
class FileController extends Controller
{
    public function attachment(Message $message): StreamedResponse
    {
        Gate::authorize('view', $message->conversation);

        abort_if($message->attachment_path === null || ! Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->download($message->attachment_path, $message->attachment_name);
    }

    public function document(DocumentVersion $documentVersion): StreamedResponse
    {
        Gate::authorize('download', $documentVersion);

        abort_unless(Storage::disk('local')->exists($documentVersion->file_path), 404);

        return Storage::disk('local')->download($documentVersion->file_path, $documentVersion->original_name);
    }

    /**
     * The optional slides sent with a draft version.
     */
    public function presentation(DocumentVersion $documentVersion): StreamedResponse
    {
        Gate::authorize('download', $documentVersion);

        abort_if($documentVersion->presentation_path === null || ! Storage::disk('local')->exists($documentVersion->presentation_path), 404);

        return Storage::disk('local')->download($documentVersion->presentation_path, (string) $documentVersion->presentation_name);
    }
}
