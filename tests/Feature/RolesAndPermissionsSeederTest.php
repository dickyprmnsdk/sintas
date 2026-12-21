<?php

use App\Enums\Feature;
use App\Enums\Role;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('each role grants only the actions assigned to it', function (Role $role, string $granted, string $denied) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    expect($user->can($granted))->toBeTrue()
        ->and($user->can($denied))->toBeFalse();
})->with([
    'mahasiswa submits titles but cannot decide them' => [Role::Mahasiswa, 'c-title-submissions', 'decide-title-approvals'],
    'dosen opens supervision chats but cannot assign supervisors' => [Role::Dosen, 'r-conversations', 'assign-supervisor-assignments'],
    'sekprodi manages periods but cannot decide titles' => [Role::Sekprodi, 'c-activity-periods', 'decide-title-approvals'],
    'kaprodi decides titles but cannot manage users' => [Role::Kaprodi, 'decide-title-approvals', 'r-users'],
]);

test('administrators pass system permissions but not program operations or students and lecturers own menus', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::Admin->value);

    Permission::query()->create(['name' => 'r-users-extra', 'guard_name' => 'web', 'feature' => 'users', 'title' => 'Read']);

    expect($admin->can('d-users'))->toBeTrue()
        ->and($admin->can('r-users-extra'))->toBeTrue()
        ->and($admin->can('r-menus'))->toBeTrue()
        ->and($admin->can('decide-title-approvals'))->toBeFalse()
        ->and($admin->can('r-schedules'))->toBeFalse()
        ->and($admin->can('c-graduation-decisions'))->toBeFalse()
        ->and($admin->can('c-title-submissions'))->toBeFalse()
        ->and($admin->can('r-conversations'))->toBeFalse();

    $this->actingAs($admin)->get(route('prodi.schedules.index'))->assertForbidden();
});

test('a lecturer who is also kaprodi holds the permissions of both roles', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Dosen->value, Role::Kaprodi->value);

    expect($user->can('r-conversations'))->toBeTrue()
        ->and($user->can('decide-title-approvals'))->toBeTrue();
});

test('every permission carries its feature and title, and re-seeding adds nothing', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->assertDatabaseCount('roles', count(Role::cases()));
    $this->assertDatabaseCount('permissions', count(Feature::catalog()));

    expect(Permission::findByName('u-users'))
        ->feature->toBe('users')
        ->title->toBe('Update');
});

test('the signed in user permissions and menus are shared with the frontend', function () {
    $this->seed(MenuSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(Role::Kaprodi->value);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.roles', [Role::Kaprodi->value])
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('decide-title-approvals')
                && ! collect($permissions)->contains('r-users'))
            ->where('navigation', fn ($navigation) => collect($navigation)->pluck('tag')->all() === ['dashboard', 'program-management', 'graduation']));
});
