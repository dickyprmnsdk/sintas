<?php

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\GraduationPredicate;
use App\Enums\RegistrationStatus;
use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\ActivityPeriod;
use App\Models\DocumentType;
use App\Models\GraduationDecision;
use App\Models\NumberingSequence;
use App\Models\Registration;
use App\Models\RequirementRuleVersion;
use App\Models\Thesis;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * @return array{student: User, thesis: Thesis, sekprodi: User, period: ActivityPeriod, documentType: DocumentType}
 */
function yudisiumSetup(): array
{
    ['student' => $student, 'thesis' => $thesis] = supervisedThesis();

    $documentType = DocumentType::query()->firstOrCreate(['name' => 'Bebas Pustaka']);
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::Yudisium, 'name' => 'Yudisium Desember']);
    $period->documentTypes()->sync([$documentType->id]);

    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    return ['student' => $student, 'thesis' => $thesis, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType];
}

function yudisiumFiles(DocumentType $documentType): array
{
    return ['files' => [$documentType->id => UploadedFile::fake()->create('bebas-pustaka.pdf', 50, 'application/pdf')]];
}

test('yudisium stays locked until the final defense is complete', function () {
    ['student' => $student, 'thesis' => $thesis, 'period' => $period, 'documentType' => $documentType] = yudisiumSetup();

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.yudisium_needs_defense')]);

    defenseOutcome($thesis, ExaminationOutcome::PassedWithRevision);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.yudisium_needs_defense')]);

    $this->actingAs($student)
        ->get(route('mahasiswa.yudisium.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('type', 'yudisium')
            ->where('defenseCompleted', false)
            ->where('approval', null));
});

test('a graduate registers, is verified, and becomes official once the decree is published', function () {
    ['student' => $student, 'thesis' => $thesis, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType] = yudisiumSetup();
    defenseOutcome($thesis, ExaminationOutcome::Passed);

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType))
        ->assertSessionHasNoErrors();

    $registration = Registration::where('activity_period_id', $period->id)->sole();

    $this->actingAs($sekprodi)
        ->post(route('prodi.registrations.decide', $registration), ['decision' => 'verified'])
        ->assertSessionHasNoErrors();

    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($sekprodi)
        ->post(route('prodi.graduation-decisions.store'), ['activity_period_id' => $period->id, 'decided_on' => '2026-12-15'])
        ->assertForbidden();

    $this->actingAs($kaprodi)
        ->post(route('prodi.graduation-decisions.store'), ['activity_period_id' => $period->id, 'decided_on' => '2026-12-15'])
        ->assertSessionHasErrors(['activity_period_id' => __('validation.custom.graduation_sequence_missing', ['module' => 'sk_yudisium'])]);

    NumberingSequence::factory()->create(['module' => 'sk_yudisium', 'prefix' => 'SK-YUD', 'format' => '{prefix}/{year}/{seq}']);

    $this->actingAs($kaprodi)
        ->post(route('prodi.graduation-decisions.store'), ['activity_period_id' => $period->id, 'decided_on' => '2026-12-15'])
        ->assertSessionHasNoErrors();

    $decision = GraduationDecision::sole();

    expect($decision->decree_number)->toBe('SK-YUD/2026/001')
        ->and($registration->fresh())
        ->graduation_decision_id->toBe($decision->id)
        ->graduation_gpa->toBe('3.20')
        ->graduation_predicate->toBe(GraduationPredicate::VerySatisfactory);

    $student->student->latestAcademicSnapshot->update(['gpa' => 3.90]);

    $this->actingAs($student)
        ->get(route('mahasiswa.yudisium.show'))
        ->assertInertia(fn (Assert $page) => $page->where('registration.graduation', null));

    $this->actingAs($sekprodi)->post(route('prodi.graduation-decisions.publish', $decision))->assertForbidden();

    $this->actingAs($sekprodi)
        ->get(route('prodi.graduation-decisions.index'))
        ->assertInertia(fn (Assert $page) => $page->where('decisions.data.0.id', $decision->id));

    $this->actingAs($kaprodi)->post(route('prodi.graduation-decisions.publish', $decision))->assertSessionHasNoErrors();

    expect($student->notifications()->get()->pluck('data.message'))->toContain('graduationPublished');

    $this->actingAs($student)
        ->get(route('mahasiswa.yudisium.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.graduation.decree_number', 'SK-YUD/2026/001')
            ->where('registration.graduation.gpa', '3.20')
            ->where('registration.graduation.predicate', 'very_satisfactory'));

    $this->actingAs($kaprodi)
        ->delete(route('prodi.graduation-decisions.destroy', $decision))
        ->assertSessionHasErrors('ids');

    $this->actingAs($sekprodi)
        ->get(route('prodi.yudisium.index'))
        ->assertInertia(fn (Assert $page) => $page->where('participants.data.0.is_graduated', true));
});

test('yudisium registrations are not offered for scheduling', function () {
    ['student' => $student, 'thesis' => $thesis, 'sekprodi' => $sekprodi, 'period' => $period, 'documentType' => $documentType] = yudisiumSetup();
    defenseOutcome($thesis, ExaminationOutcome::Passed);
    $this->actingAs($student)->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType));
    Registration::where('activity_period_id', $period->id)->sole()->update(['status' => RegistrationStatus::Verified]);

    $this->actingAs($sekprodi)
        ->get(route('prodi.schedules.index'))
        ->assertInertia(fn (Assert $page) => $page->has('registrations.data', 0));
});

test('existing roles hand graduation decrees from the sekprodi to the kaprodi', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $sekprodi = SpatieRole::findByName(Role::Sekprodi->value);
    $kaprodi = SpatieRole::findByName(Role::Kaprodi->value);
    $sekprodi->givePermissionTo(['c-graduation-decisions', 'u-graduation-decisions', 'd-graduation-decisions']);
    $kaprodi->revokePermissionTo(['c-graduation-decisions', 'u-graduation-decisions', 'd-graduation-decisions']);

    (require database_path('migrations/2026_11_25_113352_move_graduation_decisions_to_kaprodi.php'))->up();

    expect($kaprodi->fresh()->hasPermissionTo('c-graduation-decisions'))->toBeTrue()
        ->and($kaprodi->fresh()->hasPermissionTo('u-graduation-decisions'))->toBeTrue()
        ->and($sekprodi->fresh()->hasPermissionTo('c-graduation-decisions'))->toBeFalse()
        ->and($sekprodi->fresh()->hasPermissionTo('r-graduation-decisions'))->toBeTrue();
});

test('yudisium registration needs the graduation requirements once the program sets them', function () {
    ['student' => $student, 'thesis' => $thesis, 'period' => $period, 'documentType' => $documentType] = yudisiumSetup();
    defenseOutcome($thesis, ExaminationOutcome::Passed);
    RequirementRuleVersion::factory()->create([
        'study_program_id' => $thesis->study_program_id,
        'stage' => RequirementStage::Yudisium,
        'min_gpa' => 2.75,
        'min_credits' => null,
        'max_d_grades' => 1,
        'max_e_grades' => 0,
    ]);
    $student->student->latestAcademicSnapshot->update(['d_grades_count' => 2]);

    $this->actingAs($student)
        ->get(route('mahasiswa.yudisium.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requirements.status', 'not_eligible')
            ->where('requirements.met', false));

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType))
        ->assertSessionHasErrors(['registration' => __('validation.custom.yudisium_requirements')]);

    $student->student->latestAcademicSnapshot->update(['d_grades_count' => 1]);
    $student->refresh();

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), yudisiumFiles($documentType))
        ->assertSessionHasNoErrors();
});
