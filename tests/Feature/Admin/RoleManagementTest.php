<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Role as AppRole;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function roleModel(Role $role): AppRole
{
    return AppRole::query()->where('name', $role->value)->where('guard_name', 'web')->firstOrFail();
}

test('roles without role permissions cannot view or change roles', function () {
    $kaprodi = userWithRole(Role::Kaprodi);

    $this->actingAs($kaprodi)->get(route('admin.roles.index'))->assertForbidden();
    $this->actingAs($kaprodi)->get(route('admin.roles.create'))->assertForbidden();
    $this->actingAs($kaprodi)
        ->put(route('admin.roles.update', roleModel(Role::Kaprodi)), ['permissions' => ['r-users']])
        ->assertForbidden();
    $this->actingAs($kaprodi)
        ->post(route('admin.roles.store'), ['label' => 'Staf TU', 'permissions' => ['r-users']])
        ->assertForbidden();

    expect($kaprodi->fresh()->can('r-users'))->toBeFalse();
});

test('administrators see roles built-in first', function () {
    $admin = userWithRole(Role::Admin);
    AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->get(route('admin.roles.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/index')
            ->has('roles.data', 6)
            ->where('roles.data.0.name', 'admin')
            ->where('roles.data.0.users_count', 1)
            ->where('roles.data.5.name', 'staf_tu')
            ->where('roles.data.5.is_system', false));
});

test('the role form groups permissions by menu feature', function () {
    $admin = userWithRole(Role::Admin);
    $this->seed(MenuSeeder::class);

    $this->actingAs($admin)
        ->get(route('admin.roles.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/form')
            ->where('role', null)
            ->where('features.0.feature', 'dashboards')
            ->where('features', fn ($features) => collect($features)->firstWhere('feature', 'users')['permissions'] === [
                ['name' => 'r-users', 'title' => 'Read'],
                ['name' => 'c-users', 'title' => 'Create'],
                ['name' => 'u-users', 'title' => 'Update'],
                ['name' => 'd-users', 'title' => 'Delete'],
            ]));

    $this->actingAs($admin)
        ->get(route('admin.roles.edit', roleModel(Role::Dosen)))
        ->assertInertia(fn (Assert $page) => $page
            ->where('role.name', 'dosen')
            ->where('role.is_system', true)
            ->where('role.permissions', Role::Dosen->permissions()));
});

test('changing a role permissions applies to its accounts immediately', function () {
    $sekprodi = userWithRole(Role::Sekprodi);

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.roles.edit', roleModel(Role::Sekprodi)))
        ->put(route('admin.roles.update', roleModel(Role::Sekprodi)), [
            'permissions' => ['r-rooms', 'c-rooms'],
        ])
        ->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasNoErrors();

    $sekprodi = $sekprodi->fresh();

    expect($sekprodi->can('c-rooms'))->toBeTrue()
        ->and($sekprodi->can('r-schedules'))->toBeFalse();
});

test('a role needs at least one known permission', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->put(route('admin.roles.update', roleModel(Role::Dosen)), ['permissions' => ['everything-delete']])
        ->assertSessionHasErrors('permissions.0');

    $this->actingAs($admin)
        ->put(route('admin.roles.update', roleModel(Role::Dosen)), ['permissions' => []])
        ->assertSessionHasErrors('permissions');
});

test('running the seeder again keeps permissions changed in the UI', function () {
    userWithRole(Role::Admin);
    roleModel(Role::Dosen)->syncPermissions(['r-monitorings']);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(roleModel(Role::Dosen)->permissions->pluck('name')->all())->toBe(['r-monitorings']);
});

test('administrators add a role whose permissions open the matching pages', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->from(route('admin.roles.create'))
        ->post(route('admin.roles.store'), [
            'label' => 'Staf Tata Usaha',
            'description' => 'Mengelola data master prodi.',
            'permissions' => ['r-study-programs', 'c-study-programs'],
        ])
        ->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasNoErrors();

    $role = AppRole::where('name', 'staf_tata_usaha')->sole();
    $staff = User::factory()->create();
    $staff->assignRole($role);

    expect($role->label)->toBe('Staf Tata Usaha')
        ->and(AuditLog::where('action', 'role.created')->exists())->toBeTrue();

    $this->actingAs($staff)->get(route('admin.study-programs.index'))->assertOk();
    $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
});

test('an added role can be given to accounts', function () {
    $admin = userWithRole(Role::Admin);
    AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Rina Kartika',
            'email' => 'rina@example.test',
            'password' => 'Password-Kuat-123',
            'roles' => ['staf_tu'],
        ])
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'rina@example.test')->sole()->hasRole('staf_tu'))->toBeTrue();
});

test('role names must be unique', function () {
    $admin = userWithRole(Role::Admin);
    AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->post(route('admin.roles.store'), ['label' => 'staf tu', 'permissions' => ['r-users']])
        ->assertSessionHasErrors(['label' => __('validation.custom.role_label_taken')]);

    $this->actingAs($admin)
        ->post(route('admin.roles.store'), ['label' => 'Admin', 'permissions' => ['r-users']])
        ->assertSessionHasErrors(['label' => __('validation.custom.role_label_taken')]);
});

test('renaming an added role keeps its name for existing accounts', function () {
    $admin = userWithRole(Role::Admin);
    $role = AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->put(route('admin.roles.update', $role), [
            'label' => 'Staf Tata Usaha',
            'description' => 'Bagian administrasi.',
            'permissions' => ['r-activities'],
        ])
        ->assertSessionHasNoErrors();

    expect($role->fresh())
        ->name->toBe('staf_tu')
        ->label->toBe('Staf Tata Usaha')
        ->description->toBe('Bagian administrasi.')
        ->and($role->fresh()->hasPermissionTo('r-activities'))->toBeTrue();
});

test('built-in roles keep their name and cannot be deleted', function () {
    $admin = userWithRole(Role::Admin);
    $dosen = roleModel(Role::Dosen);

    $this->actingAs($admin)
        ->put(route('admin.roles.update', $dosen), ['label' => 'Pengajar', 'permissions' => ['r-conversations']])
        ->assertSessionHasNoErrors();
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $dosen))->assertForbidden();

    expect($dosen->fresh())
        ->name->toBe(Role::Dosen->value)
        ->label->toBeNull();
});

test('an added role is deleted only when no account holds it', function () {
    $admin = userWithRole(Role::Admin);
    $role = AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);
    $staff = User::factory()->create();
    $staff->assignRole($role);

    $this->actingAs($admin)
        ->delete(route('admin.roles.destroy', $role))
        ->assertSessionHasErrors(['role' => __('validation.custom.role_in_use', ['count' => 1])]);

    $staff->removeRole($role);

    $this->actingAs($admin)
        ->delete(route('admin.roles.destroy', $role))
        ->assertSessionHasNoErrors();

    expect(AppRole::where('name', 'staf_tu')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'role.deleted')->exists())->toBeTrue();
});

test('bulk delete refuses built-in or used roles and deletes the rest', function () {
    $admin = userWithRole(Role::Admin);
    $unused = AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);
    $other = AppRole::create(['name' => 'staf_keuangan', 'label' => 'Staf Keuangan', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->delete(route('admin.roles.destroy-many'), ['ids' => [$unused->id, roleModel(Role::Dosen)->id]])
        ->assertSessionHasErrors('ids');

    expect(AppRole::whereKey($unused->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.roles.destroy-many'), ['ids' => [$unused->id, $other->id]])
        ->assertSessionHasNoErrors();

    expect(AppRole::whereKey([$unused->id, $other->id])->exists())->toBeFalse();
});

test('a role that can only read roles cannot bulk delete them', function () {
    $staff = User::factory()->create();
    userWithRole(Role::Admin);
    $role = AppRole::create(['name' => 'pembaca', 'label' => 'Pembaca', 'guard_name' => 'web']);
    $role->syncPermissions(['r-roles']);
    $staff->assignRole($role);
    $target = AppRole::create(['name' => 'staf_tu', 'label' => 'Staf TU', 'guard_name' => 'web']);

    $this->actingAs($staff)->get(route('admin.roles.index'))->assertOk();
    $this->actingAs($staff)
        ->delete(route('admin.roles.destroy-many'), ['ids' => [$target->id]])
        ->assertForbidden();
});
