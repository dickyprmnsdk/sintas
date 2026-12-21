<?php

use App\Enums\Role;
use App\Models\Lecturer;
use App\Models\StudyProgram;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non administrators cannot manage lecturers', function () {
    $this->actingAs(userWithRole(Role::Dosen))
        ->get(route('admin.lecturers.index'))
        ->assertForbidden();

    $this->actingAs(userWithRole(Role::Sekprodi))
        ->post(route('admin.lecturers.store'), ['name' => 'Dosen Baru', 'nip' => '123'])
        ->assertForbidden();

    $this->assertDatabaseCount('lecturers', 0);
});

test('administrators can add a lecturer manually', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.lecturers.index'))
        ->post(route('admin.lecturers.store'), [
            'name' => 'Rina Marlina, S.E., M.M.',
            'nip' => '198801012015042001',
            'nidn' => '',
            'study_program_id' => $studyProgram->id,
        ])
        ->assertRedirect(route('admin.lecturers.index'));

    $lecturer = Lecturer::sole();

    expect($lecturer->nip)->toBe('198801012015042001')
        ->and($lecturer->nidn)->toBeNull()
        ->and($lecturer->sevima_id)->toBeNull()
        ->and($lecturer->study_program_id)->toBe($studyProgram->id);
});

test('a lecturer needs a NIP or NIDN, and both must be unique digits', function () {
    Lecturer::factory()->create(['nip' => '198801012015042001']);

    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->post(route('admin.lecturers.store'), ['name' => 'Tanpa Nomor', 'nip' => '', 'nidn' => ''])
        ->assertSessionHasErrors('nip');

    $this->actingAs($admin)
        ->post(route('admin.lecturers.store'), ['name' => 'Duplikat', 'nip' => '198801012015042001', 'nidn' => '04ab'])
        ->assertSessionHasErrors(['nip', 'nidn']);

    $this->assertDatabaseCount('lecturers', 1);
});

test('an account with the same NIP is linked to a manually added lecturer', function () {
    $user = User::factory()->create(['username' => '198801012015042001']);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.lecturers.store'), ['name' => 'Rina Marlina', 'nip' => '198801012015042001']);

    expect(Lecturer::sole()->user_id)->toBe($user->id)
        ->and($user->refresh()->hasRole(Role::Dosen->value))->toBeTrue();
});

test('lecturers synced from SEVIMA cannot be edited', function () {
    $lecturer = Lecturer::factory()->create(['sevima_id' => 'demo-dosen-1', 'name' => 'Nama SEVIMA']);

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('admin.lecturers.update', $lecturer), ['name' => 'Diubah Manual', 'nip' => $lecturer->nip])
        ->assertForbidden();

    expect($lecturer->refresh()->name)->toBe('Nama SEVIMA');
});

test('manually added lecturers can be edited and are listed with their source', function () {
    $lecturer = Lecturer::factory()->create(['name' => 'Nama Lama']);

    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->put(route('admin.lecturers.update', $lecturer), ['name' => 'Nama Baru', 'nip' => $lecturer->nip, 'nidn' => $lecturer->nidn])
        ->assertSessionHasNoErrors();

    $this->get(route('admin.lecturers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/lecturers/index')
            ->where('lecturers.data.0.name', 'Nama Baru')
            ->where('lecturers.data.0.is_synced', false));
});
