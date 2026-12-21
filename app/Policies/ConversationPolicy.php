<?php

namespace App\Policies;

use App\Enums\MessageType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

/**
 * Only the student and the supervisor of a conversation can use it (K12).
 * When the supervisor is replaced, that lecturer loses access while the
 * student keeps read-only access to the history.
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $this->isStudent($user, $conversation) || $this->isCurrentSupervisor($user, $conversation);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->isActive() && $this->view($user, $conversation);
    }

    public function uploadDraft(User $user, Conversation $conversation): bool
    {
        return $conversation->isActive() && $this->isStudent($user, $conversation);
    }

    /**
     * Review drafts and give formal stage approvals.
     */
    public function supervise(User $user, Conversation $conversation): bool
    {
        return $conversation->isActive() && $this->isCurrentSupervisor($user, $conversation);
    }

    /**
     * The sender may delete their own text or file message while the chat is
     * active. Draft uploads, draft reviews, and formal approvals stay, since
     * the approval history depends on them.
     */
    public function deleteMessage(User $user, Conversation $conversation, Message $message): bool
    {
        return $message->conversation_id === $conversation->id
            && $message->sender_id === $user->id
            && in_array($message->type, [MessageType::Text, MessageType::File], true)
            && $this->send($user, $conversation);
    }

    private function isStudent(User $user, Conversation $conversation): bool
    {
        return $conversation->studentUserId() === $user->id;
    }

    private function isCurrentSupervisor(User $user, Conversation $conversation): bool
    {
        return $conversation->supervisorAssignment->ended_at === null
            && $conversation->lecturerUserId() === $user->id;
    }
}
