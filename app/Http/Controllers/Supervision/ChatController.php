<?php

namespace App\Http\Controllers\Supervision;

use App\Enums\ApprovalStage;
use App\Enums\DocumentStage;
use App\Enums\MessageType;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\DraftReview;
use App\Models\Message;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\User;
use App\Services\Supervision\ConversationManager;
use App\Services\Supervision\StageApprovalStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The supervision chat, seen by a student (both supervisors) or by a
 * lecturer (every student they currently supervise).
 */
class ChatController extends Controller
{
    public function __construct(
        private readonly ConversationManager $conversations,
        private readonly StageApprovalStatus $approvalStatus,
    ) {}

    public function student(Request $request): Response
    {
        $thesis = $request->user()->student?->activeThesis;

        if ($thesis !== null) {
            $this->conversations->ensureForThesis($thesis);
        }

        $conversations = $thesis === null
            ? new Collection
            : $thesis->conversations()
                ->with(['supervisorAssignment.lecturer', 'thesis.student', 'thesis.studyProgram'])
                ->get()
                ->sortBy([
                    fn (Conversation $a, Conversation $b): int => ($a->supervisorAssignment->ended_at === null ? 0 : 1) <=> ($b->supervisorAssignment->ended_at === null ? 0 : 1),
                    fn (Conversation $a, Conversation $b): int => $a->supervisorAssignment->position <=> $b->supervisorAssignment->position,
                ])
                ->values();

        return $this->render($request, $conversations, 'student');
    }

    public function lecturer(Request $request): Response
    {
        $lecturer = $request->user()->lecturer;

        $assignments = $lecturer === null
            ? new Collection
            : SupervisorAssignment::query()
                ->active()
                ->where('lecturer_id', $lecturer->id)
                ->whereHas('thesis', fn ($query) => $query->active())
                ->with(['thesis.student', 'lecturer'])
                ->get();

        $assignments->each(fn (SupervisorAssignment $assignment): Conversation => $this->conversations->ensureFor($assignment));

        $conversations = Conversation::query()
            ->whereIn('supervisor_assignment_id', $assignments->pluck('id'))
            ->with(['supervisorAssignment.lecturer', 'thesis.student', 'thesis.studyProgram'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        return $this->render($request, $conversations, 'lecturer');
    }

    /**
     * @param  Collection<int, Conversation>  $conversations
     */
    private function render(Request $request, Collection $conversations, string $role): Response
    {
        $user = $request->user();
        $selected = $conversations->firstWhere('id', $request->integer('conversation'))
            ?? $conversations->first();

        if ($selected !== null) {
            $this->conversations->markRead($selected, $user);
        }

        return Inertia::render('supervision/chat', [
            'role' => $role,
            'conversations' => $conversations->map(fn (Conversation $conversation): array => [
                'id' => $conversation->id,
                'counterpart' => $role === 'student'
                    ? $conversation->supervisorAssignment->lecturer->name
                    : $conversation->thesis->student->name,
                'subtitle' => $role === 'student'
                    ? null
                    : $conversation->thesis->student->nim,
                'position' => $conversation->supervisorAssignment->position,
                'is_active' => $conversation->isActive(),
                'unread_count' => $conversation->is($selected) ? 0 : $this->conversations->unreadCount($conversation, $user),
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            ])->values(),
            'selected' => $selected === null ? null : $this->presentSelected($selected, $user),
            'uploads' => [
                'max_kilobytes' => config('sintesa.uploads.max_kilobytes'),
                'draft_extensions' => config('sintesa.uploads.draft_extensions'),
                'presentation_extensions' => config('sintesa.uploads.presentation_extensions'),
                'attachment_extensions' => config('sintesa.uploads.attachment_extensions'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSelected(Conversation $conversation, User $user): array
    {
        $thesis = $conversation->thesis;
        $level = $thesis->studyProgram->level;

        $messages = $conversation->messages()
            ->with([
                'sender:id,name',
                'replyTo.sender:id,name',
                'documentVersion.document',
                'draftReview',
                'stageApproval.documentVersion.document',
            ])
            ->latest('id')
            ->limit(config('sintesa.chat.message_limit'))
            ->get()
            ->reverse()
            ->values();

        /** @var array<int, string> $reviewsByVersion this supervisor's verdict per draft version */
        $reviewsByVersion = DraftReview::query()
            ->where('supervisor_assignment_id', $conversation->supervisor_assignment_id)
            ->get()
            ->mapWithKeys(fn (DraftReview $review): array => [$review->document_version_id => $review->status->value])
            ->all();

        return [
            'id' => $conversation->id,
            'counterpart' => $conversation->studentUserId() === $user->id
                ? $conversation->supervisorAssignment->lecturer->name
                : $thesis->student->name,
            'position' => $conversation->supervisorAssignment->position,
            'is_active' => $conversation->isActive(),
            'thesis' => [
                'title' => $thesis->title,
                'student' => $thesis->student->name,
                'nim' => $thesis->student->nim,
            ],
            'can' => [
                'send' => $user->can('send', $conversation),
                'upload_draft' => $user->can('uploadDraft', $conversation),
                'supervise' => $user->can('supervise', $conversation),
            ],
            'messages' => $messages->map(fn (Message $message): array => $this->presentMessage($message, $conversation, $user, $reviewsByVersion))->values(),
            'document_versions' => $this->documentVersions($thesis),
            'approvals' => array_map(
                fn (ApprovalStage $stage): array => [
                    ...$this->approvalStatus->summary($thesis, $stage),
                    'locked' => ! $stage->isUnlockedFor($thesis),
                ],
                ApprovalStage::supervisableFor($thesis),
            ),
            'document_stages' => array_column(DocumentStage::availableFor($level), 'value'),
            'approval_stages' => array_column(ApprovalStage::approvableFor($thesis), 'value'),
        ];
    }

    /**
     * @param  array<int, string>  $reviewsByVersion  this supervisor's verdict per draft version
     * @return array<string, mixed>
     */
    private function presentMessage(Message $message, Conversation $conversation, User $viewer, array $reviewsByVersion): array
    {
        $version = $message->documentVersion;

        return [
            'id' => $message->id,
            'type' => $message->type->value,
            'body' => $message->body,
            'is_mine' => $message->sender_id === $viewer->id,
            'can_delete' => $viewer->can('deleteMessage', [$conversation, $message]),
            'sender' => $message->sender?->name,
            'created_at' => $message->created_at?->toIso8601String(),
            'reply_to' => $message->replyTo === null ? null : [
                'id' => $message->replyTo->id,
                'sender' => $message->replyTo->sender?->name,
                'excerpt' => mb_strimwidth((string) ($message->replyTo->body ?? $message->replyTo->attachment_name ?? ''), 0, 120, '…'),
            ],
            'attachment' => $message->attachment_path === null ? null : [
                'name' => $message->attachment_name,
                'size' => $message->attachment_size,
                'url' => route('supervision.files.attachment', $message),
            ],
            'draft' => $version === null ? null : [
                'id' => $version->id,
                'stage' => $version->document->stage->value,
                'topic' => $version->document->topic,
                'version' => $version->version,
                'name' => $version->original_name,
                'url' => route('supervision.files.document', $version),
                'review_status' => $reviewsByVersion[$version->id] ?? null,
                'presentation' => $this->presentationLink($version),
                'can_delete' => $message->type === MessageType::Draft && $viewer->can('delete', $version),
            ],
            'review_status' => $message->draftReview?->status->value,
            'approval_stage' => $message->stageApproval?->stage->value,
        ];
    }

    /**
     * Every draft version of the thesis, newest first, visible to both supervisors (K13).
     *
     * @return list<array<string, mixed>>
     */
    private function documentVersions(Thesis $thesis): array
    {
        return array_values(DocumentVersion::query()
            ->whereHas('document', fn ($query) => $query->where('thesis_id', $thesis->id))
            ->with(['document', 'reviews.supervisorAssignment'])
            ->latest('id')
            ->get()
            ->map(fn (DocumentVersion $version): array => [
                'id' => $version->id,
                'stage' => $version->document->stage->value,
                'topic' => $version->document->topic,
                'version' => $version->version,
                'name' => $version->original_name,
                'uploaded_at' => $version->created_at?->toIso8601String(),
                'url' => route('supervision.files.document', $version),
                'presentation' => $this->presentationLink($version),
                'reviews' => $version->reviews->map(fn (DraftReview $review): array => [
                    'position' => $review->supervisorAssignment->position,
                    'status' => $review->status->value,
                ])->values()->all(),
            ])
            ->all());
    }

    /**
     * The optional slides of a draft version.
     *
     * @return array{name: string|null, url: string}|null
     */
    private function presentationLink(DocumentVersion $version): ?array
    {
        return $version->presentation_path === null ? null : [
            'name' => $version->presentation_name,
            'url' => route('supervision.files.presentation', $version),
        ];
    }
}
