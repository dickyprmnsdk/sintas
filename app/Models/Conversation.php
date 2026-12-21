<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The private supervision chat between a student and one supervisor.
 *
 * @property int $id
 * @property int $thesis_id
 * @property int $supervisor_assignment_id
 * @property Carbon|null $last_message_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['thesis_id', 'supervisor_assignment_id', 'last_message_at'])]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * The student's account, when linked.
     */
    public function studentUserId(): ?int
    {
        return $this->thesis->student->user_id;
    }

    /**
     * The supervisor's account, when linked.
     */
    public function lecturerUserId(): ?int
    {
        return $this->supervisorAssignment->lecturer->user_id;
    }

    /**
     * Whether the supervisor of this conversation still holds the assignment.
     */
    public function isActive(): bool
    {
        return $this->supervisorAssignment->ended_at === null
            && $this->thesis->active_student_id !== null;
    }

    /**
     * @return BelongsTo<Thesis, $this>
     */
    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * @return BelongsTo<SupervisorAssignment, $this>
     */
    public function supervisorAssignment(): BelongsTo
    {
        return $this->belongsTo(SupervisorAssignment::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }
}
