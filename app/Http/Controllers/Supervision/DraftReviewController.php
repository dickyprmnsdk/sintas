<?php

namespace App\Http\Controllers\Supervision;

use App\Enums\DraftReviewStatus;
use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\StoreDraftReviewRequest;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use App\Services\Audit\AuditLogger;
use App\Services\Supervision\ConversationManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DraftReviewController extends Controller
{
    /**
     * Record the supervisor's verdict on one draft version and post it in the chat.
     */
    public function store(StoreDraftReviewRequest $request, Conversation $conversation, DocumentVersion $documentVersion, ConversationManager $conversations, AuditLogger $audit): RedirectResponse
    {
        $status = DraftReviewStatus::from($request->validated('status'));

        DB::transaction(function () use ($request, $conversation, $documentVersion, $conversations, $status, $audit): void {
            $review = DraftReview::create([
                'document_version_id' => $documentVersion->id,
                'supervisor_assignment_id' => $conversation->supervisor_assignment_id,
                'status' => $status,
                'notes' => $request->validated('notes'),
                'reviewed_at' => CarbonImmutable::now(),
            ]);

            $conversations->post($conversation, $request->user(), [
                'type' => MessageType::DraftReview,
                'body' => $request->validated('notes'),
                'document_version_id' => $documentVersion->id,
                'draft_review_id' => $review->id,
            ]);

            $student = $conversation->thesis->student;

            $audit->record('draft.reviewed', $review, "{$student->nim} · {$student->name}", [
                'status' => $status->value,
                'document_version_id' => $documentVersion->id,
                'draft' => "{$documentVersion->document->stage->value} · {$documentVersion->document->topic} · v{$documentVersion->version}",
                'position' => $conversation->supervisorAssignment->position,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "toast.draftReview.{$status->value}"]);

        return back();
    }
}
