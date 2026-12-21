<?php

use App\Enums\ApprovalStage;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\ActivityPeriod;
use App\Models\AuditLog;
use App\Models\ExaminerAssignment;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\StudyProgram;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-20T02:00:00Z'));
});

/**
 * A supervised student with a verified final-defense (or other activity)
 * registration, the program's Kaprodi and Sekprodi, and two lecturers free
 * to examine.
 *
 * @return array{student: User, supervisor1: User, registration: Registration, kaprodi: User, sekprodi: User, examiner1: Lecturer, examiner2: Lecturer}
 */
function verifiedDefense(ApprovalStage $stage = ApprovalStage::FinalDefense): array
{
    ['student' => $student, 'supervisor1' => $supervisor1, 'thesis' => $thesis] = supervisedThesis();

    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => $stage]);
    $registration = Registration::factory()->create([
        'activity_period_id' => $period->id,
        'thesis_id' => $thesis->id,
        'status' => RegistrationStatus::Verified,
        'verified_at' => now(),
    ]);

    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    $examiner1 = Lecturer::factory()->create(['user_id' => userWithRole(Role::Dosen)->id]);
    $examiner2 = Lecturer::factory()->create(['user_id' => userWithRole(Role::Dosen)->id]);

    return [
        'student' => $student,
        'supervisor1' => $supervisor1,
        'registration' => $registration,
        'kaprodi' => kaprodiFor($thesis->study_program_id),
        'sekprodi' => $sekprodi,
        'examiner1' => $examiner1,
        'examiner2' => $examiner2,
    ];
}

/**
 * @return array<string, mixed>
 */
function slot(string $start, string $end, ?Room $room = null): array
{
    return [
        'starts_at' => $start,
        'ends_at' => $end,
        'room_id' => $room?->id,
        'meeting_url' => $room === null ? 'https://meet.example.test/x' : null,
    ];
}

test('the kaprodi assigns two different examiners who are not supervisors', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'supervisor1' => $supervisor1, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $thesis = $registration->thesis;
    $url = route('prodi.examiner-assignments.store', $thesis);

    $this->actingAs($kaprodi)
        ->get(route('prodi.examiner-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page->where('theses.data.0.id', $thesis->id));

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $supervisor1->lecturer->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasErrors(['examiner_1_id' => __('validation.custom.examiner_is_supervisor')]);

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner1->id])
        ->assertSessionHasErrors(['examiner_2_id' => __('validation.custom.examiners_must_differ')]);

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasNoErrors();

    expect($thesis->activeExaminerAssignments()->pluck('lecturer_id')->all())->toBe([$examiner1->id, $examiner2->id])
        ->and($examiner1->user->notifications()->sole()->data['message'])->toBe('examinerAssigned');

    $replacement = Lecturer::factory()->create();

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $replacement->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasErrors(['reason' => __('validation.custom.replacement_reason_required')]);

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $replacement->id, 'examiner_2_id' => $examiner2->id, 'reason' => 'Cuti'])
        ->assertSessionHasNoErrors();

    expect(ExaminerAssignment::whereNotNull('ended_at')->sole()->end_reason)->toBe('Cuti');
});

test('a lecturer above the semester examination quota needs the kaprodi to confirm', function () {
    config(['sintesa.examiner_quota_per_semester' => 2]);
    AcademicPeriod::factory()->active()->create(['name' => '2026/2027 Ganjil', 'starts_on' => now()->subMonth(), 'ends_on' => now()->addMonths(4)]);
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    ExaminerAssignment::factory()->count(2)->create(['lecturer_id' => $examiner1->id, 'assigned_at' => now()]);
    ExaminerAssignment::factory()->create(['lecturer_id' => $examiner2->id, 'assigned_at' => now()->subYear()]);
    ExaminerAssignment::factory()->create(['lecturer_id' => $examiner2->id, 'assigned_at' => now(), 'ended_at' => now()]);
    $url = route('prodi.examiner-assignments.store', $registration->thesis);

    $this->actingAs($kaprodi)
        ->get(route('prodi.examiner-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workload', ['quota' => 2, 'semester' => '2026/2027 Ganjil'])
            ->where('lecturers', fn ($lecturers) => collect($lecturers)->firstWhere('id', $examiner1->id)['semester_examinations_count'] === 2
                && collect($lecturers)->firstWhere('id', $examiner2->id)['semester_examinations_count'] === 0));

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasErrors(['over_quota' => __('validation.custom.examiner_over_quota', ['names' => $examiner1->name, 'max' => 2])]);

    expect($registration->thesis->activeExaminerAssignments()->count())->toBe(0);

    $this->actingAs($kaprodi)
        ->post($url, ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id, 'confirm_over_quota' => '1'])
        ->assertSessionHasNoErrors();

    expect($registration->thesis->activeExaminerAssignments()->pluck('lecturer_id')->all())->toBe([$examiner1->id, $examiner2->id])
        ->and(AuditLog::where('action', 'examiner.assigned')->get()->pluck('properties.over_quota', 'properties.position')->all())->toBe([1 => true, 2 => false]);
});

test('with the examination quota switched off no confirmation is asked', function () {
    config(['sintesa.examiner_quota_per_semester' => 0]);
    AcademicPeriod::factory()->active()->create(['starts_on' => now()->subMonth(), 'ends_on' => now()->addMonths(4)]);
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    ExaminerAssignment::factory()->count(20)->create(['lecturer_id' => $examiner1->id, 'assigned_at' => now()]);

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $registration->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasNoErrors();
});

test('a proposal seminar has one examiner and is assessed by supervisor 1 and examiner 1', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense(ApprovalStage::ProposalSeminar);
    $thesis = $registration->thesis;
    $slot = slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z');

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), $slot)
        ->assertSessionHasErrors(['starts_at' => __('validation.custom.schedule_needs_examiners')]);

    $this->actingAs($kaprodi)
        ->get(route('prodi.examiner-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('theses.data.0.id', $thesis->id)
            ->where('theses.data.0.stage', 'proposal_seminar'));

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasErrors('examiner_2_id');

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $thesis), ['examiner_1_id' => $examiner1->id])
        ->assertSessionHasNoErrors();

    expect($thesis->activeExaminersFor(ApprovalStage::ProposalSeminar)->pluck('lecturer_id')->all())->toBe([$examiner1->id])
        ->and($examiner1->user->notifications()->sole()->data['message'])->toBe('seminarExaminerAssigned');

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), $slot)
        ->assertSessionHasNoErrors();

    expect($registration->schedule->assessors())->toBe([
        ['lecturer_id' => $thesis->activeSupervisorAssignments()->where('position', 1)->value('lecturer_id'), 'role' => 'supervisor', 'position' => 1],
        ['lecturer_id' => $examiner1->id, 'role' => 'examiner', 'position' => 1],
    ]);
});

test('final-defense examiners are assigned separately from the proposal-seminar examiners', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $seminarExaminer, 'examiner2' => $examiner2] = verifiedDefense();
    $thesis = $registration->thesis;
    proposalSeminarResult($thesis);
    $thesis->examinerAssignments()->create(['lecturer_id' => $seminarExaminer->id, 'stage' => ApprovalStage::ProposalSeminar, 'position' => 1, 'assigned_at' => now()]);

    $this->actingAs($kaprodi)
        ->get(route('prodi.examiner-assignments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('theses.data.0.stage', 'final_defense')
            ->where('theses.data.0.examiners', []));

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z'))
        ->assertSessionHasErrors(['starts_at' => __('validation.custom.schedule_needs_examiners')]);

    $defenseExaminer = Lecturer::factory()->create();

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $thesis), ['examiner_1_id' => $defenseExaminer->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasNoErrors();

    expect($thesis->activeExaminersFor(ApprovalStage::FinalDefense)->pluck('lecturer_id')->all())->toBe([$defenseExaminer->id, $examiner2->id])
        ->and($thesis->activeExaminersFor(ApprovalStage::ProposalSeminar)->count())->toBe(1)
        ->and(ExaminerAssignment::whereNotNull('ended_at')->exists())->toBeFalse();
});

test('a proposal-seminar examiner sees only the seminar schedule, not the final defense', function () {
    ['registration' => $defense, 'examiner1' => $seminarExaminer] = verifiedDefense();
    $thesis = $defense->thesis;
    $seminarPeriod = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::ProposalSeminar]);
    $seminar = Registration::factory()->create(['activity_period_id' => $seminarPeriod->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $thesis->examinerAssignments()->create(['lecturer_id' => $seminarExaminer->id, 'stage' => ApprovalStage::ProposalSeminar, 'position' => 1, 'assigned_at' => now()]);
    $seminarSchedule = Schedule::factory()->create(['registration_id' => $seminar->id, 'published_at' => now()]);
    Schedule::factory()->create(['registration_id' => $defense->id, 'published_at' => now(), 'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(2)]);

    $this->actingAs($seminarExaminer->user)
        ->get(route('dosen.schedules.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schedules.data', 1)
            ->where('schedules.data.0.id', $seminarSchedule->id)
            ->where('schedules.data.0.role', ['kind' => 'examiner', 'position' => 1]));
});

test('a final defense is scheduled only after both examiners are assigned', function () {
    ['registration' => $registration, 'sekprodi' => $sekprodi] = verifiedDefense();

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z'))
        ->assertSessionHasErrors(['starts_at' => __('validation.custom.schedule_needs_examiners')]);
});

test('the sekprodi schedules without clashes and publishes to everyone', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $this->actingAs($kaprodi)->post(route('prodi.examiner-assignments.store', $registration->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id]);
    $room = Room::factory()->create(['name' => 'Ruang Sidang']);

    $this->actingAs($sekprodi)
        ->get(route('prodi.schedules.index', ['state' => 'published']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('awaiting', 1)
            ->where('awaiting.0.id', $registration->id));

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z', $room))
        ->assertSessionHasNoErrors();

    $this->actingAs($sekprodi)
        ->get(route('prodi.schedules.index'))
        ->assertInertia(fn (Assert $page) => $page->has('awaiting', 0));

    $schedule = Schedule::sole();

    expect($schedule->published_at)->toBeNull();

    $this->actingAs($sekprodi)->post(route('prodi.schedules.publish', $schedule))->assertSessionHasNoErrors();

    expect($schedule->fresh()->published_at)->not->toBeNull()
        ->and($student->notifications()->get()->pluck('data.message'))->toContain('schedulePublished')
        ->and($examiner2->user->notifications()->get()->pluck('data.message'))->toContain('schedulePublished');

    $this->actingAs($supervisor1)
        ->get(route('dosen.schedules.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dosen/schedules/index')
            ->where('schedules.data.0.id', $schedule->id)
            ->where('schedules.data.0.role', ['kind' => 'supervisor', 'position' => 1]));

    $this->actingAs($examiner1->user)
        ->get(route('dosen.schedules.index'))
        ->assertInertia(fn (Assert $page) => $page->where('schedules.data.0.role', ['kind' => 'examiner', 'position' => 1]));

    $this->actingAs($student)
        ->get(route('mahasiswa.final-defense.show'))
        ->assertInertia(fn (Assert $page) => $page->where('registration.schedule.room', 'Ruang Sidang'));
});

test('a schedule is set and published at least the notice days ahead', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $this->actingAs($kaprodi)->post(route('prodi.examiner-assignments.store', $registration->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id]);
    $notice = __('validation.custom.schedule_notice_too_short', ['days' => 3]);

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), slot('2026-11-22T02:00:00Z', '2026-11-22T04:00:00Z'))
        ->assertSessionHasErrors(['starts_at' => $notice]);

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), slot('2026-11-23T02:00:00Z', '2026-11-23T04:00:00Z'))
        ->assertSessionHasNoErrors();

    $this->travel(1)->days();
    $schedule = Schedule::sole();

    $this->actingAs($sekprodi)
        ->post(route('prodi.schedules.publish', $schedule))
        ->assertSessionHasErrors(['schedule' => $notice]);

    expect($schedule->fresh()->published_at)->toBeNull();

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), [...slot('2026-11-23T02:00:00Z', '2026-11-23T04:00:00Z'), 'notes' => 'Bawa naskah cetak'])
        ->assertSessionHasNoErrors();

    expect($schedule->fresh()->notes)->toBe('Bawa naskah cetak');
});

test('a slot clashing with the room or a lecturer is refused', function () {
    ['registration' => $first, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $this->actingAs($kaprodi)->post(route('prodi.examiner-assignments.store', $first->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id]);
    $room = Room::factory()->create(['name' => 'Ruang Sidang']);
    $this->actingAs($sekprodi)->put(route('prodi.schedules.store', $first), slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z', $room));

    ['registration' => $second, 'kaprodi' => $otherKaprodi, 'sekprodi' => $otherSekprodi, 'examiner2' => $freeExaminer] = verifiedDefense();
    $this->actingAs($otherKaprodi)->post(route('prodi.examiner-assignments.store', $second->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $freeExaminer->id]);

    $this->actingAs($otherSekprodi)
        ->put(route('prodi.schedules.store', $second), slot('2026-12-01T03:00:00Z', '2026-12-01T05:00:00Z', $room))
        ->assertSessionHasErrors('starts_at');

    $message = session('errors')->first('starts_at');

    expect($message)->toContain('Ruang Sidang')
        ->and($message)->toContain($examiner1->name);

    $this->actingAs($otherSekprodi)
        ->put(route('prodi.schedules.store', $second), slot('2026-12-01T04:00:00Z', '2026-12-01T06:00:00Z', $room))
        ->assertSessionHasNoErrors();

    expect(Schedule::count())->toBe(2);
});

test('schedules stay within the sekprodi program and need a place', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $this->actingAs($kaprodi)->post(route('prodi.examiner-assignments.store', $registration->thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id]);

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), ['starts_at' => '2026-12-01T02:00:00Z', 'ends_at' => '2026-12-01T04:00:00Z'])
        ->assertSessionHasErrors(['room_id' => __('validation.custom.schedule_needs_place')]);

    $outsider = userWithRole(Role::Sekprodi);
    $outsider->programScopes()->create(['study_program_id' => StudyProgram::factory()->create()->id, 'role' => Role::Sekprodi]);

    $this->actingAs($outsider)
        ->put(route('prodi.schedules.store', $registration), slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z'))
        ->assertForbidden();
});

test('a final defense needs all four panel members: both supervisors and both examiners', function () {
    ['registration' => $registration, 'kaprodi' => $kaprodi, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense();
    $thesis = $registration->thesis;
    $slot = slot('2026-12-01T02:00:00Z', '2026-12-01T04:00:00Z');

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $thesis), ['examiner_1_id' => $examiner1->id])
        ->assertSessionHasErrors('examiner_2_id');

    $this->actingAs($kaprodi)
        ->post(route('prodi.examiner-assignments.store', $thesis), ['examiner_1_id' => $examiner1->id, 'examiner_2_id' => $examiner2->id])
        ->assertSessionHasNoErrors();

    $supervisor2 = $thesis->activeSupervisorAssignments()->where('position', 2)->sole();
    $supervisor2->update(['ended_at' => now()]);

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), $slot)
        ->assertSessionHasErrors(['starts_at' => __('validation.custom.schedule_needs_examiners')]);

    $supervisor2->update(['ended_at' => null]);

    $this->actingAs($sekprodi)
        ->put(route('prodi.schedules.store', $registration), $slot)
        ->assertSessionHasNoErrors();

    expect(array_map(fn (array $assessor): string => "{$assessor['role']}{$assessor['position']}", $registration->fresh()->schedule->assessors()))
        ->toBe(['supervisor1', 'supervisor2', 'examiner1', 'examiner2']);
});

test('the student sends presentation slides after verification and the panel downloads them', function () {
    Storage::fake('local');
    ['student' => $student, 'registration' => $registration, 'sekprodi' => $sekprodi, 'examiner1' => $examiner1, 'examiner2' => $examiner2] = verifiedDefense(ApprovalStage::ProposalSeminar);
    $thesis = $registration->thesis;
    $thesis->examinerAssignments()->create(['lecturer_id' => $examiner1->id, 'stage' => ApprovalStage::ProposalSeminar, 'position' => 1, 'assigned_at' => now()]);
    $supervisor2 = $thesis->activeSupervisorAssignments()->where('position', 2)->sole()->lecturer->user;
    $url = route('registrations.presentation.store', $registration);

    $this->actingAs($student)
        ->post($url, ['file' => UploadedFile::fake()->create('foto.png', 100, 'image/png')])
        ->assertSessionHasErrors('file');

    $this->actingAs($student)
        ->post($url, ['file' => UploadedFile::fake()->create('slide-lama.pptx', 300, 'application/vnd.openxmlformats-officedocument.presentationml.presentation')])
        ->assertSessionHasNoErrors();
    $oldPath = $registration->fresh()->presentation_path;

    $this->actingAs($student)
        ->post($url, ['file' => UploadedFile::fake()->create('slide-sempro.pdf', 300, 'application/pdf')])
        ->assertSessionHasNoErrors();

    $registration->refresh();
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($registration->presentation_path);
    expect($registration->presentation_name)->toBe('slide-sempro.pdf');

    $download = route('registrations.presentation.download', $registration);
    $this->actingAs($examiner1->user)->get($download)->assertOk();
    $this->actingAs($sekprodi)->get($download)->assertOk();
    $this->actingAs($supervisor2)->get($download)->assertForbidden();
    $this->actingAs($examiner2->user)->get($download)->assertForbidden();

    $this->actingAs($student)
        ->get(route('mahasiswa.proposal-seminar.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.presentation.name', 'slide-sempro.pdf')
            ->where('registration.presentation.can_upload', true)
            ->has('panel', 2)
            ->where('panel.0.role', 'supervisor')
            ->where('panel.0.position', 1)
            ->where('panel.1', ['role' => 'examiner', 'position' => 1, 'name' => $examiner1->name]));
});

test('slides cannot be sent before verification or after the result is finalized', function () {
    Storage::fake('local');
    ['student' => $student, 'registration' => $registration, 'examiner1' => $examiner1] = verifiedDefense();
    $file = fn () => UploadedFile::fake()->create('slide.pptx', 100, 'application/vnd.openxmlformats-officedocument.presentationml.presentation');

    $registration->update(['status' => RegistrationStatus::Submitted]);
    $this->actingAs($student)->post(route('registrations.presentation.store', $registration), ['file' => $file()])->assertForbidden();

    $registration->update(['status' => RegistrationStatus::Verified]);
    $schedule = Schedule::factory()->create(['registration_id' => $registration->id]);
    $schedule->result()->create(['final_score' => 80, 'outcome' => 'passed', 'finalized_at' => now()]);
    $this->actingAs($student)->post(route('registrations.presentation.store', $registration), ['file' => $file()])->assertForbidden();

    $this->actingAs($examiner1->user)->post(route('registrations.presentation.store', $registration), ['file' => $file()])->assertForbidden();

    expect($registration->fresh()->presentation_path)->toBeNull();
});
