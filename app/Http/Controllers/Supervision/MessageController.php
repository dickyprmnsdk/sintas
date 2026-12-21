<?php

namespace App\Http\Controllers\Supervision;

use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Audit\AuditLogger;
use App\Services\Supervision\ConversationManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MessageController extends Controller
{
    /**
     * Store a text message, optionally replying to another message or
     * carrying an attachment. A plain "ACC" text never approves anything.
     */
    public function store(StoreMessageRequest $request, Conversation $conversation, ConversationManager $conversations): RedirectResponse
    {
        $attachment = $request->file('attachment');
        $attachment = $attachment instanceof UploadedFile ? $attachment : null;
        $path = null;

        if ($attachment !== null) {
            $path = $attachment->store("conversations/{$conversation->id}", 'local');

            if ($path === false) {
                throw new RuntimeException('The attachment could not be stored.');
            }
        }

        try {
            $conversations->post($conversation, $request->user(), [
                'type' => $attachment === null ? MessageType::Text : MessageType::File,
                'body' => $request->validated('body'),
                'reply_to_id' => $request->validated('reply_to_id'),
                'attachment_path' => $path,
                'attachment_name' => $attachment?->getClientOriginalName(),
                'attachment_mime' => $attachment?->getMimeType(),
                'attachment_size' => $attachment?->getSize(),
            ]);
        } catch (Throwable $exception) {
            /* Do not leave an orphaned file when the message cannot be saved. */
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back();
    }

    /**
     * Delete one of the user's own text or file messages, with its
     * attachment. The audit log records the deletion, never the content.
     */
    public function destroy(Conversation $conversation, Message $message, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('deleteMessage', [$conversation, $message]);

        $audit->record('message.deleted', $message, "#{$conversation->id}", [
            'type' => $message->type->value,
            'had_attachment' => $message->attachment_path !== null,
        ]);

        $attachmentPath = $message->attachment_path;
        $message->delete();

        if ($attachmentPath !== null) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return back();
    }
}
