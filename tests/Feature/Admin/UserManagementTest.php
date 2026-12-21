<?php

use App\Enums\Role;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('non administrators cannot manage accounts', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.users.index'))
        ->assertForbidden();

    $this->actingAs(userWithRole(Role::Sekprodi))
        ->post(route('admin.users.store'), [
            'name' => 'Penyusup',
            'email' => 'penyusup@sintesa.test',
            'password' => 'password-awal-123',
            'roles' => ['admin'],
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'penyusup@sintesa.test']);
});

test('administrators can search accounts by NIM or NIP', function () {
    User::factory()->create(['name' => 'Siti Mahasiswa', 'username' => '2021010001']);
    User::factory()->create(['name' => 'Budi Dosen', 'username' => '198001012005011001']);

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.users.index', ['search' => '2021010001']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Siti Mahasiswa'));
});

test('a new account gets its roles, program scope, and an initial password to change', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.users.store'), [
            'name' => 'Kaprodi Manajemen',
            'email' => 'Kaprodi.MNJ@Sintesa.test',
            'username' => '198001012005011001',
            'password' => 'password-awal-123',
            'roles' => ['dosen', 'kaprodi'],
            'kaprodi_program_ids' => [$studyProgram->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'kaprodi.mnj@sintesa.test')->sole();

    expect($user->must_change_password)->toBeTrue()
        ->and(Hash::check('password-awal-123', $user->password))->toBeTrue()
        ->and($user->getRoleNames()->sort()->values()->all())->toBe(['dosen', 'kaprodi'])
        ->and($user->actsForStudyProgram(Role::Kaprodi, $studyProgram))->toBeTrue();
});

test('kaprodi and sekprodi roles require a study program', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.users.store'), [
            'name' => 'Sekprodi Tanpa Prodi',
            'email' => 'sekprodi@sintesa.test',
            'password' => 'password-awal-123',
            'roles' => ['sekprodi'],
        ])
        ->assertSessionHasErrors([
            'sekprodi_program_ids' => 'Pilih minimal satu program studi untuk role Sekretaris Prodi.',
        ]);

    $this->assertDatabaseMissing('users', ['email' => 'sekprodi@sintesa.test']);
});

test('program scopes are ignored for roles that were not selected', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.users.store'), [
            'name' => 'Dosen Biasa',
            'email' => 'dosen@sintesa.test',
            'password' => 'password-awal-123',
            'roles' => ['dosen'],
            'kaprodi_program_ids' => [$studyProgram->id],
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('user_program_scopes', 0);
});

test('email and username must be unique and roles must be known', function () {
    User::factory()->create(['email' => 'ada@sintesa.test', 'username' => '2021010001']);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.users.store'), [
            'name' => 'Duplikat',
            'email' => 'ADA@sintesa.test',
            'username' => '2021010001',
            'password' => 'password-awal-123',
            'roles' => ['superadmin'],
        ])
        ->assertSessionHasErrors(['email', 'username', 'roles.0']);
});

test('updating an account without a password keeps the current password', function () {
    $user = User::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'roles' => ['mahasiswa'],
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Nama Baru')
        ->and(Hash::check('password', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->hasRole('mahasiswa'))->toBeTrue();
});

test('resetting a password requires the user to change it again', function () {
    $user = User::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'password-reset-123',
            'roles' => ['mahasiswa'],
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect(Hash::check('password-reset-123', $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue();
});

test('removing a scoped role removes its program scopes', function () {
    $studyProgram = StudyProgram::factory()->create();
    $user = userWithRole(Role::Dosen, Role::Kaprodi);
    $user->programScopes()->create(['study_program_id' => $studyProgram->id, 'role' => Role::Kaprodi]);

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => ['dosen'],
            'kaprodi_program_ids' => [$studyProgram->id],
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->actsForStudyProgram(Role::Kaprodi, $studyProgram))->toBeFalse();
    $this->assertDatabaseCount('user_program_scopes', 0);
});

test('administrators cannot remove their own administrator role', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['dosen'],
        ])
        ->assertSessionHasErrors(['roles' => 'Anda tidak dapat mencabut role Administrator dari akun Anda sendiri.']);

    expect($admin->refresh()->hasRole('admin'))->toBeTrue();
});
