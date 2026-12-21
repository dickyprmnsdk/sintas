<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserProgramScopeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The study program a Kaprodi or Sekprodi account is responsible for.
 *
 * @property int $id
 * @property int $user_id
 * @property int $study_program_id
 * @property Role $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'study_program_id', 'role'])]
class UserProgramScope extends Model
{
    /** @use HasFactory<UserProgramScopeFactory> */
    use HasFactory;

    /**
     * Roles whose permissions are limited to the assigned study programs.
     *
     * @var list<Role>
     */
    public const SCOPED_ROLES = [Role::Kaprodi, Role::Sekprodi];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }
}
