<?php

namespace Database\Seeders;

use App\Enums\Feature;
use App\Enums\Role as RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Create every permission defined in code and the built-in roles.
     *
     * Safe to run repeatedly. Administrators can change role permissions in
     * the UI, so existing roles keep their current permissions; they only
     * receive the defaults of permissions that did not exist before this run.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissions = [];

        foreach (Feature::catalog() as $definition) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'web'],
                ['feature' => $definition['feature'], 'title' => $definition['title']],
            );

            if ($permission->wasRecentlyCreated) {
                $newPermissions[] = $permission->name;
            } elseif ($permission->feature === null) {
                $permission->update(['feature' => $definition['feature'], 'title' => $definition['title']]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RoleName::cases() as $roleName) {
            $role = Role::findOrCreate($roleName->value, 'web');
            $defaults = $roleName->permissions();

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($defaults);
            } else {
                $role->givePermissionTo(array_values(array_intersect($defaults, $newPermissions)));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
