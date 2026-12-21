<?php

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\ActivityPeriod;
use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\Thesis;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A supervised thesis whose title was approved the given number of months ago.
 *
 * @return array{student: User, thesis: Thesis, kaprodi: User}
 */
function thesisApprovedMonthsAgo(int $months): array
{
    ['student' => $student, 'thesis' => $thesis] = supervisedThesis();
    $thesis->update(['title_approved_at' => now()->subMonths($months)]);

    return ['student' => $student, 'thesis' => $thesis, 'kaprodi' => kaprodiFor($thesis->study_program_id)];
}

test('monitoring shows where the thesis stands in the supervision period', function (int $months, string $status) {
    ['kaprodi' => $kaprodi] = thesisApprovedMonthsAgo($months);

    $this->actingAs($kaprodi)
        ->get(route('prodi.monitoring.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('theses.data.0.period.status', $status)
            ->where('theses.data.0.can_change_title', true));
})->with([
    'within two semesters' => [6, 'on_track'],
    'in the two-month extension' => [13, 'extension'],
    'after the extension' => [15, 'overdue'],
]);

test('the kaprodi closes an overdue thesis and the student submits a new title', function () {
    ['student' => $student, 'thesis' => $thesis, 'kaprodi' => $kaprodi] = thesisApprovedMonthsAgo(15);

    $this->actingAs($student)
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('thesis.period.status', 'overdue')
            ->where('closedThesis', null));

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-changes.store', $thesis), ['reason' => 'Masa bimbingan dan perpanjangan habis tanpa sidang.'])
        ->assertSessionHasNoErrors();

    $thesis->refresh();

    expect($thesis->active_student_id)->toBeNull()
        ->and($thesis->closed_by)->toBe($kaprodi->id)
        ->and(SupervisorAssignment::where('thesis_id', $thesis->id)->whereNull('ended_at')->exists())->toBeFalse()
        ->and($student->notifications()->get()->pluck('data.message'))->toContain('titleChangeRequired');

    $this->actingAs($student->fresh())
        ->get(route('mahasiswa.title.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('thesis', null)
            ->where('canSubmit', true)
            ->where('closedThesis.reason', 'Masa bimbingan dan perpanjangan habis tanpa sidang.'));

    $this->actingAs($student->fresh())
        ->post(route('mahasiswa.title.store'), ['titles' => array_map(fn (string $title): array => [
            'title' => $title,
            'summary' => str_repeat('Penelitian ini mengkaji topik yang diusulkan. ', 3),
        ], [
            'Strategi Pemasaran Digital Koperasi Pesantren di Jawa Barat',
            'Pengaruh Kualitas Layanan terhadap Loyalitas Nasabah BMT',
            'Analisis Kelayakan Usaha Kuliner Halal di Kabupaten Bogor',
        ])])
        ->assertSessionHasNoErrors();

    expect(Thesis::where('student_id', $student->student->id)->count())->toBe(2)
        ->and($student->student->fresh()->activeThesis->isNot($thesis))->toBeTrue();
});

test('a title change waits until the extension has run out', function (int $months, ?ExaminationOutcome $defense) {
    ['thesis' => $thesis, 'kaprodi' => $kaprodi] = thesisApprovedMonthsAgo($months);

    if ($defense !== null) {
        defenseOutcome($thesis, $defense);
    }

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-changes.store', $thesis), ['reason' => 'Masa bimbingan sudah habis.'])
        ->assertSessionHasErrors(['reason' => __('validation.custom.title_change_not_due')]);

    expect($thesis->fresh()->active_student_id)->not->toBeNull();
})->with([
    'still in the extension' => [13, null],
    'final defense already passed' => [15, ExaminationOutcome::Passed],
]);

test('a title change waits until an open defense registration is settled', function () {
    ['thesis' => $thesis, 'kaprodi' => $kaprodi] = thesisApprovedMonthsAgo(15);
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $registration = Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $payload = ['reason' => 'Masa bimbingan sudah habis.'];

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-changes.store', $thesis), $payload)
        ->assertSessionHasErrors(['reason' => __('validation.custom.title_change_registration_open')]);

    $registration->update(['status' => RegistrationStatus::Rejected]);

    $this->actingAs($kaprodi)
        ->post(route('prodi.title-changes.store', $thesis), $payload)
        ->assertSessionHasNoErrors();

    expect($thesis->fresh()->active_student_id)->toBeNull();
});

test('only a kaprodi of the program changes the title', function () {
    ['thesis' => $thesis] = thesisApprovedMonthsAgo(15);
    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    $this->actingAs($sekprodi)
        ->post(route('prodi.title-changes.store', $thesis), ['reason' => 'Masa bimbingan sudah habis.'])
        ->assertForbidden();

    $this->actingAs(kaprodiFor(Thesis::factory()->create()->study_program_id))
        ->post(route('prodi.title-changes.store', $thesis), ['reason' => 'Masa bimbingan sudah habis.'])
        ->assertForbidden();

    expect($thesis->fresh()->active_student_id)->not->toBeNull();
});
