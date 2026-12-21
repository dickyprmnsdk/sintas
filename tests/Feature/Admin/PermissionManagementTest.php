<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Permission;
use Database\Seeders\MenuSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->seed(MenuSeeder::class);
});

test('administrators list permissions with their menu feature', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.permissions.index', ['search' => 'r-users']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/permissions/index')
            ->has('permissions.data', 1)
            ->where('permissions.data.0.name', 'r-users')
            ->where('permissions.data.0.feature', 'users')
            ->where('permissions.data.0.is_system', true)
            ->where('features', fn ($features) => collect($features)->pluck('value')->contains('rooms')));
});

test('a new permission must follow the naming rule and belong to a menu feature', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.permissions.store'), ['title' => 'Export', 'name' => 'Export Rooms', 'feature' => 'kantin'])
        ->assertSessionHasErrors(['name', 'feature']);

    $this->actingAs($this->admin)
        ->post(route('admin.permissions.store'), ['title' => 'Export', 'name' => 'export-rooms', 'feature' => 'rooms'])
        ->assertSessionHasNoErrors();

    expect(Permission::findByName('export-rooms'))
        ->feature->toBe('rooms')
        ->title->toBe('Export')
        ->and(AuditLog::where('action', 'permission.created')->exists())->toBeTrue();
});

test('permissions used by the code keep their name and cannot be deleted', function () {
    $permission = Permission::findByName('r-users');

    $this->actingAs($this->admin)
        ->put(route('admin.permissions.update', $permission), ['title' => 'Lihat', 'name' => 'r-akun', 'feature' => 'menus'])
        ->assertSessionHasNoErrors();

    expect($permission->fresh())
        ->name->toBe('r-users')
        ->feature->toBe('users')
        ->title->toBe('Lihat');

    $this->actingAs($this->admin)
        ->delete(route('admin.permissions.destroy', $permission))
        ->assertSessionHasErrors('ids');

    $custom = Permission::query()->create(['name' => 'export-rooms', 'guard_name' => 'web', 'feature' => 'rooms', 'title' => 'Export']);

    $this->actingAs($this->admin)
        ->delete(route('admin.permissions.destroy-many'), ['ids' => [$custom->id, $permission->id]])
        ->assertSessionHasErrors('ids');

    $this->actingAs($this->admin)
        ->delete(route('admin.permissions.destroy-many'), ['ids' => [$custom->id]])
        ->assertSessionHasNoErrors();

    expect(Permission::query()->whereKey($custom->id)->exists())->toBeFalse()
        ->and(Permission::query()->whereKey($permission->id)->exists())->toBeTrue();
});

test('only roles with the permission feature may manage permissions', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.permissions.index'))
        ->assertForbidden();

    $this->actingAs(userWithRole(Role::Kaprodi))
        ->post(route('admin.permissions.store'), ['title' => 'Export', 'name' => 'export-rooms', 'feature' => 'rooms'])
        ->assertForbidden();
});
