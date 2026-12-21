<?php

use App\Enums\ApprovalStage;
use App\Enums\EducationLevel;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\ActivityPeriod;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\Registration;
use App\Models\RequirementRuleVersion;
use App\Models\Schedule;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * A supervised student whose two supervisors approved the same proposal
 * draft, an open period of their program requiring one document, and the
 * Sekprodi of that program.
 *
 * @return array{student: User, sekprodi: User, period: ActivityPeriod, documentType: DocumentType}
 */
function readyToRegister(bool $approved = true): array
{
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();

    test()->actingAs($student)->post(route('supervision.drafts.store', $conversation1), [
        'stage' => 'proposal',
        'topic' => 'Proposal lengkap',
        'file' => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
    ]);
    $version = DocumentVersion::query()->latest('id')->firstOrFail();

    if ($approved) {
        foreach ([[$supervisor1, $conversation1], [$supervisor2, $conversation2]] as [$supervisor, $conversation]) {
            test()->actingAs($supervisor)->post(route('supervision.approvals.store', $conversation), [
                'stage' => 'proposal_seminar',
                'document_version_id' => $version->id,
            ]);
        }
    }

    $documentType = DocumentType::query()->firstOrCreate(['name' => 'Lembar Persetujuan']);
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id]);
    $period->documentTypes()->sync([$documentType->id]);

    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    return ['student' => $student, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType];
}

/**
 * @return array{files: array<int, UploadedFile>}
 */
function registrationFiles(DocumentType $documentType, string $name = 'persetujuan.pdf'): array
{
    return ['files' => [$documentType->id => UploadedFile::fake()->create($name, 100, 'application/pdf')]];
}

test('a student with both approvals registers for an open period', function () {
    ['student' => $student, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType] = readyToRegister();

    $this->actingAs($student)
        ->get(route('mahasiswa.proposal-seminar.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mahasiswa/registration')
            ->where('approval.complete', true)
            ->where('periods.0.id', $period->id)
            ->where('registration', null));

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasNoErrors();

    $registration = Registration::sole();

    expect($registration->status)->toBe(RegistrationStatus::Submitted)
        ->and($registration->currentDocuments)->toHaveCount(1)
        ->and($sekprodi->notifications()->sole()->data['message'])->toBe('registrationSubmitted');

    Storage::disk('local')->assertExists($registration->currentDocuments->first()->file_path);
});

test('registration is refused without both approvals, outside the period, or without documents', function () {
    ['student' => $student, 'period' => $period, 'documentType' => $documentType] = readyToRegister(approved: false);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.registration_needs_approval')]);

    ['student' => $student, 'period' => $period, 'documentType' => $documentType] = readyToRegister();

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), ['files' => []])
        ->assertSessionHasErrors(['files' => __('validation.custom.registration_documents_missing')]);

    $period->update(['opens_at' => now()->subWeeks(2), 'closes_at' => now()->subWeek()]);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.period_closed')]);

    expect(Registration::count())->toBe(0);
});

test('a full period and a second registration of the same kind are refused', function () {
    ['student' => $student, 'period' => $period, 'documentType' => $documentType] = readyToRegister();
    $period->update(['quota' => 1]);
    Registration::factory()->create(['activity_period_id' => $period->id]);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.period_full')]);

    $period->update(['quota' => null]);

    $this->actingAs($student)->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))->assertSessionHasNoErrors();

    $otherPeriod = ActivityPeriod::factory()->create(['study_program_id' => $period->study_program_id]);
    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $otherPeriod), [])
        ->assertSessionHasErrors(['registration' => __('validation.custom.registration_active_elsewhere')]);
});

test('a student who failed the seminar can register again in a later period', function () {
    ['student' => $student, 'period' => $period, 'documentType' => $documentType] = readyToRegister();
    $period->documentTypes()->sync([]);
    $failed = Registration::factory()->create([
        'activity_period_id' => $period->id,
        'thesis_id' => $student->student->activeThesis->id,
        'status' => RegistrationStatus::Verified,
    ]);
    $schedule = Schedule::factory()->create(['registration_id' => $failed->id, 'published_at' => now()]);
    $schedule->result()->create(['outcome' => ExaminationOutcome::Failed, 'notes' => 'Perlu perbaikan metodologi', 'finalized_at' => now()]);

    $nextPeriod = ActivityPeriod::factory()->create(['study_program_id' => $period->study_program_id]);
    $nextPeriod->documentTypes()->sync([$documentType->id]);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $nextPeriod), registrationFiles($documentType))
        ->assertSessionHasNoErrors();

    expect(Registration::where('activity_period_id', $nextPeriod->id)->sole()->status)->toBe(RegistrationStatus::Submitted);
});

test('the sekprodi asks for fixes and the student replaces a document keeping the old one', function () {
    ['student' => $student, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType] = readyToRegister();
    $this->actingAs($student)->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType, 'lama.pdf'));
    $registration = Registration::sole();

    $this->actingAs($sekprodi)
        ->post(route('prodi.registrations.decide', $registration), ['decision' => 'revision_requested', 'notes' => ''])
        ->assertSessionHasErrors(['notes' => __('validation.custom.registration_notes_required')]);

    $this->actingAs($sekprodi)
        ->post(route('prodi.registrations.decide', $registration), ['decision' => 'revision_requested', 'notes' => 'Tanda tangan belum lengkap.'])
        ->assertSessionHasNoErrors();

    expect($student->notifications()->get()->pluck('data.message'))->toContain('registrationDecided.revision_requested');

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType, 'baru.pdf'))
        ->assertSessionHasNoErrors();

    $registration->refresh();

    expect($registration->status)->toBe(RegistrationStatus::Submitted)
        ->and($registration->documents)->toHaveCount(2)
        ->and($registration->currentDocuments->sole()->original_name)->toBe('baru.pdf');

    $this->actingAs($sekprodi)
        ->post(route('prodi.registrations.decide', $registration), ['decision' => 'verified'])
        ->assertSessionHasNoErrors();

    expect($registration->fresh()->status)->toBe(RegistrationStatus::Verified);
});

test('registrations and their files stay within the program', function () {
    ['student' => $student, 'period' => $period, 'documentType' => $documentType] = readyToRegister();
    $this->actingAs($student)->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType));
    $registration = Registration::sole();
    $document = $registration->currentDocuments->first();

    $otherSekprodi = userWithRole(Role::Sekprodi);
    $otherSekprodi->programScopes()->create(['study_program_id' => StudyProgram::factory()->create()->id, 'role' => Role::Sekprodi]);

    $this->actingAs($otherSekprodi)
        ->get(route('prodi.registrations.index'))
        ->assertInertia(fn (Assert $page) => $page->has('registrations.data', 0));
    $this->actingAs($otherSekprodi)
        ->post(route('prodi.registrations.decide', $registration), ['decision' => 'verified'])
        ->assertForbidden();
    $this->actingAs($otherSekprodi)
        ->get(route('registrations.documents.download', $document))
        ->assertForbidden();
    $this->actingAs(userWithRole(Role::Mahasiswa))
        ->get(route('registrations.documents.download', $document))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('registrations.documents.download', $document))
        ->assertOk();
});

test('a sekprodi opens periods only for their programs and D3 has no proposal seminar', function () {
    ['sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType] = readyToRegister();
    $d3 = StudyProgram::factory()->level(EducationLevel::D3)->create();
    $sekprodi->programScopes()->create(['study_program_id' => $d3->id, 'role' => Role::Sekprodi]);
    $foreign = StudyProgram::factory()->create();

    $payload = fn (int $programId, string $type) => [
        'study_program_id' => $programId,
        'type' => $type,
        'name' => 'Gelombang 2',
        'opens_at' => now()->toIso8601String(),
        'closes_at' => now()->addWeek()->toIso8601String(),
        'document_type_ids' => [$documentType->id],
    ];

    $this->actingAs($sekprodi)
        ->post(route('prodi.activity-periods.store'), $payload($foreign->id, 'final_defense'))
        ->assertSessionHasErrors(['study_program_id' => __('validation.custom.program_not_managed')]);
    $this->actingAs($sekprodi)
        ->post(route('prodi.activity-periods.store'), $payload($d3->id, 'proposal_seminar'))
        ->assertSessionHasErrors(['type' => __('validation.custom.stage_not_for_level')]);
    $this->actingAs($sekprodi)
        ->post(route('prodi.activity-periods.store'), $payload($d3->id, 'final_defense'))
        ->assertSessionHasNoErrors();

    $created = ActivityPeriod::where('study_program_id', $d3->id)->sole();

    expect($created->type)->toBe(ApprovalStage::FinalDefense)
        ->and($created->documentTypes->pluck('id')->all())->toBe([$documentType->id]);

    Registration::factory()->create(['activity_period_id' => $period->id]);

    $this->actingAs($sekprodi)
        ->delete(route('prodi.activity-periods.destroy', $period))
        ->assertSessionHasErrors('ids');
});

test('the final defense registration waits for a passed proposal seminar', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();
    $documentType = DocumentType::query()->firstOrCreate(['name' => 'Naskah Lengkap']);
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $period->documentTypes()->sync([$documentType->id]);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.final_defense_needs_seminar')]);

    proposalSeminarResult($thesis);
    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), [
        'stage' => 'thesis',
        'topic' => 'Naskah lengkap',
        'file' => UploadedFile::fake()->create('naskah.pdf', 200, 'application/pdf'),
    ]);
    $version = DocumentVersion::query()->latest('id')->firstOrFail();

    foreach ([[$supervisor1, $conversation1], [$supervisor2, $conversation2]] as [$supervisor, $conversation]) {
        $this->actingAs($supervisor)->post(route('supervision.approvals.store', $conversation), [
            'stage' => 'final_defense',
            'document_version_id' => $version->id,
        ])->assertSessionHasNoErrors();
    }

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasNoErrors();

    expect($thesis->registrations()->whereHas('activityPeriod', fn ($query) => $query->where('type', ApprovalStage::FinalDefense))->count())->toBe(1);
});

test('the final defense needs all credits and the minimum GPA once the program sets them', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();
    $documentType = DocumentType::query()->firstOrCreate(['name' => 'Naskah Lengkap']);
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $period->documentTypes()->sync([$documentType->id]);
    proposalSeminarResult($thesis);

    $this->actingAs($student)->post(route('supervision.drafts.store', $conversation1), [
        'stage' => 'thesis',
        'topic' => 'Naskah lengkap',
        'file' => UploadedFile::fake()->create('naskah.pdf', 200, 'application/pdf'),
    ]);
    $version = DocumentVersion::query()->latest('id')->firstOrFail();

    foreach ([[$supervisor1, $conversation1], [$supervisor2, $conversation2]] as [$supervisor, $conversation]) {
        $this->actingAs($supervisor)->post(route('supervision.approvals.store', $conversation), [
            'stage' => 'final_defense',
            'document_version_id' => $version->id,
        ]);
    }

    RequirementRuleVersion::factory()->create([
        'study_program_id' => $thesis->study_program_id,
        'stage' => RequirementStage::FinalDefense,
        'min_gpa' => 3.00,
        'min_credits' => 144,
    ]);

    $this->actingAs($student)
        ->get(route('mahasiswa.final-defense.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('seminarPassed', true)
            ->where('requirements.status', 'not_eligible')
            ->where('requirements.met', false));

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.final_defense_requirements')]);

    $student->student->latestAcademicSnapshot->update(['credits_earned' => 144]);
    $student->refresh();

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), registrationFiles($documentType))
        ->assertSessionHasNoErrors();
});
