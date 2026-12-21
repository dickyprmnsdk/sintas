<?php

namespace App\Models;

use App\Enums\Feature;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * A permission named `{action}-{feature}`. Permissions defined in code
 * (App\Enums\Feature) are checked by routes and cannot be renamed or deleted;
 * administrators may add their own for new menus.
 *
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property string|null $feature
 * @property string|null $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Permission extends SpatiePermission
{
    /**
     * Whether application code checks this permission.
     */
    public function isSystem(): bool
    {
        return in_array($this->name, array_column(Feature::catalog(), 'name'), true);
    }
}
