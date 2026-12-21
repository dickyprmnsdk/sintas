<?php

namespace App\Models;

use App\Enums\Role as SystemRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * An account role. The built-in roles (App\Enums\Role) drive the student and
 * lecturer menus and cannot be renamed or deleted; roles an administrator
 * adds only grant what their permissions allow.
 *
 * @property int $id
 * @property string $name
 * @property string|null $label
 * @property string|null $description
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $users_count
 */
class Role extends SpatieRole
{
    /**
     * Every web role, built-in roles first.
     *
     * @return Collection<int, Role>
     */
    public static function ordered(): Collection
    {
        return self::query()
            ->where('guard_name', 'web')
            ->get()
            ->sortBy(fn (Role $role): array => $role->sortKey())
            ->values();
    }

    /**
     * Whether this is one of the built-in roles.
     */
    public function isSystem(): bool
    {
        return SystemRole::tryFrom($this->name) !== null;
    }

    /**
     * The display name: translated for built-in roles, as entered otherwise.
     */
    public function displayName(): string
    {
        return SystemRole::tryFrom($this->name)?->label() ?? ($this->label ?? $this->name);
    }

    /**
     * Built-in roles first in their fixed order, then added roles by name.
     *
     * @return array{0: int, 1: string}
     */
    public function sortKey(): array
    {
        $position = array_search($this->name, array_column(SystemRole::cases(), 'value'), true);

        return [$position === false ? PHP_INT_MAX : $position, $this->displayName()];
    }

    /**
     * What the UI needs to show a role.
     *
     * @return array{name: string, label: string|null, description: string|null, is_system: bool}
     */
    public function toSummary(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'is_system' => $this->isSystem(),
        ];
    }
}
