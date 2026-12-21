<?php

use App\Enums\EducationLevel;
use App\Enums\Role;
use App\Models\Student;
use App\Models\StudyProgram;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('admin.study-programs.index'))->assertRedirect(route('login'));
});

test('non administrators cannot manage study programs', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.study-programs.index'))
        ->assertForbidden();

    $this->actingAs(userWithRole(Role::Mahasiswa))
        ->post(route('admin.study-programs.store'), ['code' => 'MNJ', 'name' => 'Manajemen', 'level' => 'S1'])
        ->assertForbidden();

    $this->assertDatabaseMissing('study_programs', ['code' => 'MNJ']);
});

test('administrators see the list of study programs', function () {
    $studyProgram = StudyProgram::factory()->level(EducationLevel::D3)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.study-programs.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/study-programs/index')
            ->where('studyPrograms.data.0.code', $studyProgram->code)
            ->where('studyPrograms.data.0.level', 'D3'));
});

test('the list can be searched and sized by the page-size selector', function () {
    StudyProgram::factory()->create(['code' => 'KWU-D3', 'name' => 'Kewirausahaan']);
    StudyProgram::factory()->count(30)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.study-programs.index', ['search' => 'kewirausahaan']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('studyPrograms.data', 1)
            ->where('studyPrograms.data.0.code', 'KWU-D3')
            ->where('filters.search', 'kewirausahaan'));

    $this->get(route('admin.study-programs.index', ['per_page' => 25]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('studyPrograms.data', 25)
            ->where('filters.per_page', 25));
});

test('an unsupported page size falls back to ten rows', function () {
    StudyProgram::factory()->count(12)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->get(route('admin.study-programs.index', ['per_page' => 5000]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('studyPrograms.data', 10)
            ->where('filters.per_page', 10));
});

test('administrators can create a study program', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.study-programs.index', ['search' => 'Manajemen']))
        ->post(route('admin.study-programs.store'), [
            'code' => 'MNJ-S1',
            'name' => 'Manajemen',
            'level' => 'S1',
        ])
        ->assertRedirect(route('admin.study-programs.index', ['search' => 'Manajemen']));

    $this->assertDatabaseHas('study_programs', ['code' => 'MNJ-S1', 'name' => 'Manajemen', 'level' => 'S1']);
});

test('a duplicate code or unknown level is rejected', function () {
    StudyProgram::factory()->create(['code' => 'MNJ-S1']);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.study-programs.store'), [
            'code' => 'MNJ-S1',
            'name' => 'Manajemen',
            'level' => 'S3',
        ])
        ->assertSessionHasErrors(['code', 'level']);

    expect(StudyProgram::where('code', 'MNJ-S1')->count())->toBe(1);
});

test('a study program keeps its own code when updated', function () {
    $studyProgram = StudyProgram::factory()->create(['code' => 'AKT-S1']);

    $this->actingAs(userWithRole(Role::Admin))
        ->put(route('admin.study-programs.update', $studyProgram), [
            'code' => 'AKT-S1',
            'name' => 'Akuntansi',
            'level' => 'S1',
        ])
        ->assertSessionHasNoErrors();

    expect($studyProgram->refresh()->name)->toBe('Akuntansi');
});

test('an unused study program can be deleted', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.study-programs.index'))
        ->delete(route('admin.study-programs.destroy', $studyProgram))
        ->assertRedirect(route('admin.study-programs.index'));

    $this->assertModelMissing($studyProgram);
});

test('a study program with students cannot be deleted', function () {
    $studyProgram = StudyProgram::factory()->create();
    Student::factory()->for($studyProgram)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.study-programs.index'))
        ->delete(route('admin.study-programs.destroy', $studyProgram))
        ->assertRedirect(route('admin.study-programs.index'));

    $this->assertModelExists($studyProgram);
});

test('selected study programs are deleted together, skipping those still in use', function () {
    $unused = StudyProgram::factory()->count(2)->create();
    $inUse = StudyProgram::factory()->create();
    Student::factory()->for($inUse)->create();

    $this->actingAs(userWithRole(Role::Admin))
        ->from(route('admin.study-programs.index'))
        ->delete(route('admin.study-programs.destroy-many'), [
            'ids' => [...$unused->pluck('id'), $inUse->id],
        ])
        ->assertRedirect(route('admin.study-programs.index'))
        ->assertInertiaFlash('toast.message', 'toast.studyProgramsPartiallyDeleted')
        ->assertInertiaFlash('toast.params', ['count' => 2, 'skipped' => 1]);

    $unused->each(fn (StudyProgram $studyProgram) => $this->assertModelMissing($studyProgram));
    $this->assertModelExists($inUse);
});

test('bulk delete requires at least one existing study program', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->delete(route('admin.study-programs.destroy-many'), ['ids' => []])
        ->assertSessionHasErrors('ids');

    $this->delete(route('admin.study-programs.destroy-many'), ['ids' => [999999]])
        ->assertSessionHasErrors('ids.0');
});

test('non administrators cannot bulk delete study programs', function () {
    $studyProgram = StudyProgram::factory()->create();

    $this->actingAs(userWithRole(Role::Sekprodi))
        ->delete(route('admin.study-programs.destroy-many'), ['ids' => [$studyProgram->id]])
        ->assertForbidden();

    $this->assertModelExists($studyProgram);
});
