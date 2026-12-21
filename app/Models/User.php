<?php

namespace App\Models;

use App\Enums\EducationLevel;
use App\Enums\Feature;
use App\Enums\Role as RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $avatar_path
 * @property string|null $siakad_photo_url
 * @property-read string|null $avatar
 * @property string|null $username
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Role> $roles
 */
#[Fillable(['name', 'email', 'username', 'password', 'must_change_password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'avatar_path', 'siakad_photo_url'])]
#[Appends(['avatar'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * @return HasMany<UserProgramScope, $this>
     */
    public function programScopes(): HasMany
    {
        return $this->hasMany(UserProgramScope::class);
    }

    /**
     * Permission names the user passes, for showing buttons and menus.
     * Administrators also pass every non-personal permission (Gate::before).
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        $names = $this->getAllPermissions()->pluck('name');

        if ($this->hasRole(RoleName::Admin->value)) {
            $personal = array_map(
                fn (Feature $feature): string => $feature->value,
                array_filter(Feature::cases(), fn (Feature $feature): bool => $feature->isPersonal()),
            );

            $names = $names->merge(Permission::query()
                ->where('guard_name', 'web')
                ->where(fn ($query) => $query->whereNull('feature')->orWhereNotIn('feature', $personal))
                ->pluck('name'));
        }

        return array_values($names->unique()->all());
    }

    /**
     * The photo shown for the user: their own upload first, otherwise the
     * photo from SIAKAD Cloud, otherwise none (initials are shown).
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => match (true) {
            $this->avatar_path !== null => route('profile.photo.show', ['user' => $this->id, 'v' => substr(md5($this->avatar_path), 0, 8)], absolute: false),
            default => $this->siakad_photo_url,
        });
    }

    /**
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * The degree level of the student's program, which names their final
     * work; null for staff.
     */
    public function workLevel(): ?EducationLevel
    {
        return $this->student?->studyProgram?->level;
    }

    /**
     * @return HasOne<Lecturer, $this>
     */
    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class);
    }

    /**
     * Determine whether the user holds the given role and is assigned to the study program.
     */
    public function actsForStudyProgram(RoleName $role, StudyProgram|int $studyProgram): bool
    {
        $studyProgramId = $studyProgram instanceof StudyProgram ? $studyProgram->getKey() : $studyProgram;

        return $this->hasRole($role->value)
            && $this->programScopes()
                ->where('role', $role->value)
                ->where('study_program_id', $studyProgramId)
                ->exists();
    }

    /**
     * Study programs the user manages in the given role, or null when an
     * administrator may see every program.
     *
     * @return list<int>|null
     */
    public function managedProgramIds(RoleName $role): ?array
    {
        if ($this->hasRole(RoleName::Admin->value)) {
            return null;
        }

        return array_values($this->programScopes()
            ->where('role', $role->value)
            ->pluck('study_program_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * Whether the user manages the study program in the given role
     * (administrators manage every program).
     */
    public function managesProgram(RoleName $role, int $studyProgramId): bool
    {
        $ids = $this->managedProgramIds($role);

        return $ids === null || in_array($studyProgramId, $ids, true);
    }
}
