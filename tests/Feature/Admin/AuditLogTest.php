<?php

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DocumentVersion;
use App\Models\Lecturer;
use App\Models\StudyProgram;
use App\Models\TitleSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as RoleModel;

test('only administrators can view the audit log', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.audit-logs.index'))
        ->assertForbidden();
});

test('account changes are logged without ever storing the password', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Rina Marlina',
        'email' => 'rina@sintesa.test',
        'password' => 'rahasia-awal-123',
        'roles' => ['dosen'],
    ]);

    $user = User::where('email', 'rina@sintesa.test')->sole();

    $this->actingAs($admin)->put(route('admin.users.update', $user), [
        'name' => 'Rina Marlina, S.E.',
        'email' => 'rina@sintesa.test',
        'password' => 'rahasia-baru-456',
        'roles' => ['dosen', 'kaprodi'],
        'kaprodi_program_ids' => [StudyProgram::factory()->create()->id],
    ]);

    $created = AuditLog::where('action', 'user.created')->sole();
    $updated = AuditLog::where('action', 'user.updated')->sole();

    expect($created->user_id)->toBe($admin->id)
        ->and($created->subject_label)->toBe('Rina Marlina')
        ->and($updated->properties['password_reset'])->toBeTrue()
        ->and($updated->properties['changed_fields'])->toBe(['name'])
        ->and($updated->properties['roles_after'])->toBe(['dosen', 'kaprodi']);

    $allProperties = AuditLog::pluck('properties')->toJson();

    expect($allProperties)->not->toContain('rahasia-awal-123')
        ->and($allProperties)->not->toContain('rahasia-baru-456');
});

test('role permission changes record what was granted and revoked', function () {
    $admin = userWithRole(Role::Admin);
    $dosen = RoleModel::findByName(Role::Dosen->value, 'web');

    $kept = array_values(array_diff(Role::Dosen->permissions(), ['r-assessments', 'c-assessments', 'u-assessments']));

    $this->actingAs($admin)->put(route('admin.roles.update', $dosen), [
        'permissions' => [...$kept, 'r-monitorings'],
    ]);

    $entry = AuditLog::where('action', 'role.permissions_updated')->sole();

    expect($entry->properties['granted'])->toBe(['r-monitorings'])
        ->and($entry->properties['revoked'])->toEqualCanonicalizing(['r-assessments', 'c-assessments', 'u-assessments']);
});

test('title decisions are logged with the deciding kaprodi and notes', function () {
    $submission = TitleSubmission::factory()->create();
    $kaprodi = kaprodiFor($submission->thesis->study_program_id);

    $this->actingAs($kaprodi)->post(route('prodi.title-submissions.decide', $submission), [
        'decision' => 'revision_requested',
        'notes' => 'Persempit objek penelitian.',
    ]);

    $entry = AuditLog::where('action', 'title.decided')->sole();

    expect($entry->user_id)->toBe($kaprodi->id)
        ->and($entry->subject_id)->toBe($submission->id)
        ->and($entry->properties['decision'])->toBe('revision_requested')
        ->and($entry->properties['notes'])->toBe('Persempit objek penelitian.');
});

test('replacing a supervisor logs the replaced lecturer and the reason', function () {
    ['thesis' => $thesis, 'supervisor2' => $supervisor2] = supervisedThesis();
    $replacement = Lecturer::factory()->create(['name' => 'Dr. Lina Marlina']);
    $kaprodi = kaprodiFor($thesis->study_program_id);

    app(AssignSupervisors::class)->handle($thesis, $kaprodi, [1 => $replacement->id, 2 => $supervisor2->lecturer->id], 'Tugas belajar');

    $entry = AuditLog::where('action', 'supervisor.assigned')->latest('id')->first();

    expect($entry->user_id)->toBe($kaprodi->id)
        ->and($entry->properties['lecturer'])->toBe('Dr. Lina Marlina')
        ->and($entry->properties['replaced_lecturer'])->not->toBeNull()
        ->and($entry->properties['reason'])->toBe('Tugas belajar');
});

test('stage approvals are logged', function () {
    Storage::fake('local');
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), [
        'stage' => 'proposal',
        'topic' => 'Bab 1',
        'file' => UploadedFile::fake()->create('bab1.pdf', 100, 'application/pdf'),
    ]);

    $this->actingAs($supervisor1)->post(route('supervision.approvals.store', $conversation1), [
        'stage' => 'proposal_seminar',
        'document_version_id' => DocumentVersion::sole()->id,
    ]);

    $entry = AuditLog::where('action', 'stage.approved')->sole();

    expect($entry->user_id)->toBe($supervisor1->id)
        ->and($entry->properties['stage'])->toBe('proposal_seminar')
        ->and($entry->properties['position'])->toBe(1);
});

test('audit entries cannot be changed or deleted', function () {
    $entry = AuditLog::create(['action' => 'user.created', 'created_at' => now()]);

    expect(fn () => $entry->update(['action' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);

    expect($entry->fresh()->action)->toBe('user.created');
});

test('the audit page lists entries and can be searched', function () {
    $admin = userWithRole(Role::Admin);
    AuditLog::create(['action' => 'user.created', 'subject_label' => 'Rina Marlina', 'created_at' => now()]);
    AuditLog::create(['action' => 'study_program.created', 'subject_label' => 'S1 Manajemen', 'created_at' => now()]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['search' => 'Rina']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/audit-logs/index')
            ->has('entries.data', 1)
            ->where('entries.data.0.action', 'user.created'));
});
