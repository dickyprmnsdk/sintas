<?php

namespace App\Services\Supervision;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Creates supervision conversations and records messages in them.
 * The database is the source of truth; screens only refresh from it.
 */
class ConversationManager
{
    /**
     * The conversation of one supervisor assignment, created with its two
     * participants (student and supervisor) when it does not exist yet.
     */
    public function ensureFor(SupervisorAssignment $assignment): Conversation
    {
        $conversation = Conversation::query()->firstOrCreate(
            ['supervisor_assignment_id' => $assignment->id],
            ['thesis_id' => $assignment->thesis_id],
        );

        $userIds = array_filter([
            $assignment->thesis->student->user_id,
            $assignment->lecturer->user_id,
        ]);

        foreach ($userIds as $userId) {
            ConversationParticipant::query()->firstOrCreate([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
            ]);
        }

        return $conversation;
    }

    /**
     * Ensure a conversation exists for each current supervisor of the thesis.
     */
    public function ensureForThesis(Thesis $thesis): void
    {
        $thesis->activeSupervisorAssignments()->with(['thesis.student', 'lecturer'])->get()
            ->each(fn (SupervisorAssignment $assignment): Conversation => $this->ensureFor($assignment));
    }

    /**
     * Store a message, move the conversation to the top, and count it as
     * read by its sender.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function post(Conversation $conversation, User $sender, array $attributes): Message
    {
        $message = $conversation->messages()->create([
            ...$attributes,
            'sender_id' => $sender->id,
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);
        $this->markRead($conversation, $sender);

        return $message;
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        ConversationParticipant::query()->updateOrCreate(
            ['conversation_id' => $conversation->id, 'user_id' => $user->id],
            ['last_read_at' => CarbonImmutable::now()],
        );
    }

    /**
     * Messages from others that the user has not seen yet.
     */
    public function unreadCount(Conversation $conversation, User $user): int
    {
        $lastReadAt = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->value('last_read_at');

        return $conversation->messages()
            ->where(fn ($query) => $query->whereNull('sender_id')->orWhere('sender_id', '!=', $user->id))
            ->when($lastReadAt !== null, fn ($query) => $query->where('created_at', '>', $lastReadAt))
            ->count();
    }
}
