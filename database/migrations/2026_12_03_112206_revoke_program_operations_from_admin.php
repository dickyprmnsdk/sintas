<?php

use App\Enums\Feature;
use App\Enums\Role as RoleName;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Program management, seminars and defenses, and yudisium are the Kaprodi's
 * and Sekprodi's work, so the Administrator role no longer holds those
 * permissions (and the Gate bypass skips them). Their menus disappear from
 * the Administrator's sidebar.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $role = Role::query()->where('name', RoleName::Admin->value)->where('guard_name', 'web')->first();

        if ($role === null) {
            return;
        }

        $role->revokePermissionTo(array_values(array_intersect($this->permissionNames(), $role->permissions()->pluck('name')->all())));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $role = Role::query()->where('name', RoleName::Admin->value)->where('guard_name', 'web')->first();

        $role?->givePermissionTo($this->permissionNames());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return list<string>
     */
    private function permissionNames(): array
    {
        $names = [];

        foreach (Feature::cases() as $feature) {
            if ($feature->isProgramOperation()) {
                foreach ($feature->actions() as $action) {
                    $names[] = $feature->permission($action);
                }
            }
        }

        return $names;
    }
};
