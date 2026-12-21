<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Lecturer;
use App\Models\NumberingSequence;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use Inertia\Testing\AssertableInertia as Assert;

function approvedThesis(): Thesis
{
    return Thesis::factory()->withApprovedTitle()->create();
}

test('a kaprodi assigns supervisor 1 and 2 to an approved title', function () {
    $thesis = approvedThesis();
    [$first, $second] = Lecturer::factory()->count(2)->create();
    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($kaprodi)
        ->from(route('prodi.supervisor-assignments.index'))
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $first->id,
            'supervisor_2_id' => $second->id,
        ])
        ->assertRedirect(route('prodi.supervisor-assignments.index'))
        ->assertSessionHasNoErrors();

    $assignments = $thesis->activeSupervisorAssignments()->get();

    expect($assignments->pluck('lecturer_id', 'position')->all())->toBe([1 => $first->id, 2 => $second->id])
        ->and($assignments->first()->assigned_by)->toBe($kaprodi->id);
});

test('one appointment gets one decree number and a replacement gets a new one', function () {
    $thesis = approvedThesis();
    [$first, $second, $replacement] = Lecturer::factory()->count(3)->create();
    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($kaprodi)->post(route('prodi.supervisor-assignments.store', $thesis), ['supervisor_1_id' => $first->id, 'supervisor_2_id' => $second->id]);

    expect($thesis->activeSupervisorAssignments()->pluck('decree_number')->all())->toBe([null, null]);

    $thesis->supervisorAssignments()->delete();
    NumberingSequence::factory()->create(['module' => 'sk_pembimbing', 'prefix' => 'SK-PBB', 'format' => '{prefix}/{year}/{seq}']);

    $this->actingAs($kaprodi)->post(route('prodi.supervisor-assignments.store', $thesis), ['supervisor_1_id' => $first->id, 'supervisor_2_id' => $second->id]);

    $year = now()->year;

    expect($thesis->activeSupervisorAssignments()->orderBy('position')->pluck('decree_number')->all())->toBe(["SK-PBB/{$year}/001", "SK-PBB/{$year}/001"]);

    $this->actingAs($kaprodi)->post(route('prodi.supervisor-assignments.store', $thesis), [
        'supervisor_1_id' => $first->id,
        'supervisor_2_id' => $replacement->id,
        'reason' => 'Pembimbing pindah tugas',
    ])->assertSessionHasNoErrors();

    expect($thesis->activeSupervisorAssignments()->orderBy('position')->pluck('decree_number')->all())->toBe(["SK-PBB/{$year}/001", "SK-PBB/{$year}/002"]);

    $this->actingAs($kaprodi)
        ->get(route('prodi.supervisor-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page->where('theses.data.0.supervisors.2.decree_number', "SK-PBB/{$year}/002"));
});

test('a lecturer at the supervision quota is shown and needs the kaprodi to confirm', function () {
    config(['sintesa.supervisor_quota' => 2]);
    $thesis = approvedThesis();
    [$busy, $free] = Lecturer::factory()->count(2)->create();
    SupervisorAssignment::factory()->count(2)->create(['lecturer_id' => $busy->id]);
    $kaprodi = kaprodiFor($thesis->study_program_id);
    $url = route('prodi.supervisor-assignments.store', $thesis);

    $this->actingAs($kaprodi)
        ->get(route('prodi.supervisor-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('quota', 2)
            ->where('lecturers', fn ($lecturers) => collect($lecturers)->firstWhere('id', $busy->id)['active_supervisions_count'] === 2));

    $this->actingAs($kaprodi)
        ->post($url, ['supervisor_1_id' => $busy->id, 'supervisor_2_id' => $free->id])
        ->assertSessionHasErrors(['over_quota' => __('validation.custom.supervisor_over_quota', ['names' => $busy->name, 'max' => 2])]);

    expect($thesis->activeSupervisorAssignments()->count())->toBe(0);

    $this->actingAs($kaprodi)
        ->post($url, ['supervisor_1_id' => $busy->id, 'supervisor_2_id' => $free->id, 'confirm_over_quota' => '1'])
        ->assertSessionHasNoErrors();

    expect($thesis->activeSupervisorAssignments()->pluck('lecturer_id', 'position')->all())->toBe([1 => $busy->id, 2 => $free->id])
        ->and(AuditLog::where('action', 'supervisor.assigned')->get()->pluck('properties.over_quota', 'properties.position')->all())->toBe([1 => true, 2 => false]);
});

test('both supervisors must be different lecturers', function () {
    $thesis = approvedThesis();
    $lecturer = Lecturer::factory()->create();

    $this->actingAs(kaprodiFor($thesis->study_program_id))
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $lecturer->id,
            'supervisor_2_id' => $lecturer->id,
        ])
        ->assertSessionHasErrors(['supervisor_2_id' => __('validation.custom.supervisors_must_differ')]);

    $this->assertDatabaseCount('supervisor_assignments', 0);
});

test('replacing a supervisor needs a reason and keeps the previous assignment', function () {
    $thesis = approvedThesis();
    [$first, $second, $replacement] = Lecturer::factory()->count(3)->create();
    SupervisorAssignment::factory()->create(['thesis_id' => $thesis->id, 'lecturer_id' => $first->id, 'position' => 1]);
    SupervisorAssignment::factory()->create(['thesis_id' => $thesis->id, 'lecturer_id' => $second->id, 'position' => 2]);
    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($kaprodi)
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $replacement->id,
            'supervisor_2_id' => $second->id,
        ])
        ->assertSessionHasErrors(['reason' => __('validation.custom.replacement_reason_required')]);

    $this->actingAs($kaprodi)
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $replacement->id,
            'supervisor_2_id' => $second->id,
            'reason' => 'Dosen sebelumnya tugas belajar.',
        ])
        ->assertSessionHasNoErrors();

    $ended = SupervisorAssignment::where('lecturer_id', $first->id)->sole();

    expect($ended->ended_at)->not->toBeNull()
        ->and($ended->ended_by)->toBe($kaprodi->id)
        ->and($ended->end_reason)->toBe('Dosen sebelumnya tugas belajar.')
        ->and($thesis->activeSupervisorAssignments()->pluck('lecturer_id', 'position')->all())
        ->toBe([1 => $replacement->id, 2 => $second->id])
        ->and(SupervisorAssignment::where('lecturer_id', $second->id)->count())->toBe(1);
});

test('supervisors can only be assigned after the title is approved', function () {
    $thesis = Thesis::factory()->create();
    [$first, $second] = Lecturer::factory()->count(2)->create();

    $this->actingAs(kaprodiFor($thesis->study_program_id))
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $first->id,
            'supervisor_2_id' => $second->id,
        ])
        ->assertForbidden();
});

test('a kaprodi cannot assign supervisors in another program', function () {
    $thesis = approvedThesis();
    [$first, $second] = Lecturer::factory()->count(2)->create();

    $this->actingAs(kaprodiFor(StudyProgram::factory()->create()->id))
        ->post(route('prodi.supervisor-assignments.store', $thesis), [
            'supervisor_1_id' => $first->id,
            'supervisor_2_id' => $second->id,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('supervisor_assignments', 0);
});

test('lecturers see only the students they currently supervise', function () {
    $lecturerUser = userWithRole(Role::Dosen);
    $lecturer = Lecturer::factory()->create(['user_id' => $lecturerUser->id]);
    $mine = SupervisorAssignment::factory()->create(['lecturer_id' => $lecturer->id]);
    SupervisorAssignment::factory()->create(['lecturer_id' => $lecturer->id, 'ended_at' => now()]);
    SupervisorAssignment::factory()->create();

    $this->actingAs($lecturerUser)
        ->get(route('dosen.supervisions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dosen/supervisions/index')
            ->where('isLinked', true)
            ->has('assignments.data', 1)
            ->where('assignments.data.0.id', $mine->id));
});

test('the student sees the approved title and assigned supervisors', function () {
    $user = studentAccount();
    $thesis = Thesis::factory()->withApprovedTitle()->create(['student_id' => $user->student->id]);
    $lecturer = Lecturer::factory()->create(['name' => 'Dr. Ahmad Fauzi, S.E., M.M.']);
    SupervisorAssignment::factory()->create(['thesis_id' => $thesis->id, 'lecturer_id' => $lecturer->id, 'position' => 1]);

    $this->actingAs($user)
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmit', false)
            ->where('thesis.title', $thesis->title)
            ->where('thesis.supervisors.0.name', 'Dr. Ahmad Fauzi, S.E., M.M.'));

    expect(Student::count())->toBeGreaterThan(0);
});
