<?php

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\ActivityPeriod;
use App\Models\Assessment;
use App\Models\ExaminationResult;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A published final defense that already started, with both supervisors and
 * two examiners, a general rubric (60/40, pass 70), and the program Sekprodi.
 *
 * @return array{student: User, schedule: Schedule, sekprodi: User, assessors: list<User>, rubric: RubricVersion}
 */
function startedDefense(): array
{
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis] = supervisedThesis();

    $examiners = [];

    foreach ([1, 2] as $position) {
        $user = userWithRole(Role::Dosen);
        $lecturer = Lecturer::factory()->create(['user_id' => $user->id]);
        $thesis->examinerAssignments()->create(['lecturer_id' => $lecturer->id, 'position' => $position, 'assigned_at' => now()]);
        $examiners[] = $user;
    }

    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $registration = Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $schedule = Schedule::factory()->create([
        'registration_id' => $registration->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'meeting_url' => 'https://meet.example.test/x',
        'published_at' => now()->subDay(),
    ]);

    $rubric = RubricVersion::query()->create(['type' => ApprovalStage::FinalDefense, 'study_program_id' => null, 'version' => 1, 'passing_score' => 70]);
    $rubric->components()->create(['name' => 'Isi', 'weight' => 60, 'sort_order' => 1]);
    $rubric->components()->create(['name' => 'Presentasi', 'weight' => 40, 'sort_order' => 2]);

    $sekprodi = userWithRole(Role::Sekprodi);
    $sekprodi->programScopes()->create(['study_program_id' => $thesis->study_program_id, 'role' => Role::Sekprodi]);

    return ['student' => $student, 'schedule' => $schedule, 'sekprodi' => $sekprodi, 'assessors' => [$supervisor1, $supervisor2, ...$examiners], 'rubric' => $rubric];
}

/**
 * @return array<string, mixed>
 */
function scoresFor(RubricVersion $rubric, float $content, float $presentation): array
{
    [$first, $second] = $rubric->components()->pluck('id')->all();

    return ['scores' => [$first => $content, $second => $presentation]];
}

test('the sekprodi creates rubric versions whose weights total 100', function () {
    ['sekprodi' => $sekprodi, 'schedule' => $schedule] = startedDefense();
    $programId = $schedule->registration->activityPeriod->study_program_id;

    $payload = fn (array $components) => [
        'type' => 'final_defense',
        'study_program_id' => $programId,
        'passing_score' => 65,
        'components' => $components,
    ];

    $this->actingAs($sekprodi)
        ->post(route('prodi.rubrics.store'), $payload([['name' => 'Isi', 'weight' => 50], ['name' => 'Presentasi', 'weight' => 30]]))
        ->assertSessionHasErrors(['components' => __('validation.custom.rubric_weights_total', ['total' => 80])]);

    $this->actingAs($sekprodi)
        ->post(route('prodi.rubrics.store'), [...$payload([['name' => 'Isi', 'weight' => 100]]), 'study_program_id' => null])
        ->assertSessionHasErrors(['study_program_id' => __('validation.custom.rubric_general_admin_only')]);

    $this->actingAs($sekprodi)->post(route('prodi.rubrics.store'), $payload([['name' => 'Isi', 'weight' => 70], ['name' => 'Presentasi', 'weight' => 30]]))->assertSessionHasNoErrors();
    $this->actingAs($sekprodi)->post(route('prodi.rubrics.store'), $payload([['name' => 'Isi', 'weight' => 100]]))->assertSessionHasNoErrors();

    $current = RubricVersion::current(ApprovalStage::FinalDefense, $programId);

    expect($current->version)->toBe(2)
        ->and($current->study_program_id)->toBe($programId)
        ->and($current->components->pluck('name')->all())->toBe(['Isi']);
});

test('assessors score with the rubric fixed on the first score', function () {
    ['schedule' => $schedule, 'assessors' => $assessors, 'rubric' => $rubric] = startedDefense();

    $this->actingAs($assessors[0])
        ->get(route('dosen.assessments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dosen/assessments/index')
            ->where('schedules.data.0.is_assessor', true)
            ->where('schedules.data.0.rubric.version', 1));

    $this->actingAs($assessors[0])
        ->put(route('dosen.assessments.store', $schedule), ['scores' => [$rubric->components()->value('id') => 80]])
        ->assertSessionHasErrors(['scores' => __('validation.custom.assessment_incomplete')]);

    $this->actingAs($assessors[0])
        ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 80, 70))
        ->assertSessionHasNoErrors();

    expect(Assessment::sole()->total_score)->toBe('76.00')
        ->and($schedule->fresh()->rubric_version_id)->toBe($rubric->id);

    $newer = RubricVersion::query()->create(['type' => ApprovalStage::FinalDefense, 'version' => 2, 'passing_score' => 50]);
    $newer->components()->create(['name' => 'Semua', 'weight' => 100, 'sort_order' => 1]);

    $this->actingAs($assessors[1])
        ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 90, 90))
        ->assertSessionHasNoErrors();

    expect(Assessment::where('rubric_version_id', $rubric->id)->count())->toBe(2);

    $this->actingAs(userWithRole(Role::Dosen))
        ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 90, 90))
        ->assertForbidden();
});

test('the score report reaches the sekprodi, who declares the outcome only once every panel member has scored', function () {
    Storage::fake('local');
    ['student' => $student, 'schedule' => $schedule, 'sekprodi' => $sekprodi, 'assessors' => $assessors, 'rubric' => $rubric] = startedDefense();

    $this->actingAs($sekprodi)
        ->post(route('prodi.examination-results.finalize', $schedule), ['outcome' => 'passed'])
        ->assertSessionHasErrors(['outcome' => __('validation.custom.result_needs_scores')]);

    foreach ([[80, 70], [90, 90], [70, 70]] as $index => [$content, $presentation]) {
        $this->actingAs($assessors[$index])
            ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, $content, $presentation))
            ->assertSessionHasNoErrors();
    }

    expect($sekprodi->notifications()->count())->toBe(0);

    $this->actingAs($assessors[3])->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 80, 80));
    $this->actingAs($assessors[3])->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 80, 80));

    expect($sekprodi->notifications()->sole()->data['message'])->toBe('assessmentsComplete');

    $this->actingAs($sekprodi)
        ->get(route('prodi.examination-results.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('schedules.data.0.is_complete', true)
            ->where('schedules.data.0.final_score', 79)
            ->where('schedules.data.0.recommendation', 'passed'));

    $this->actingAs($sekprodi)
        ->post(route('prodi.examination-results.finalize', $schedule), ['outcome' => 'passed_with_revision', 'notes' => ''])
        ->assertSessionHasErrors(['notes' => __('validation.custom.result_notes_required')]);

    $this->actingAs($sekprodi)
        ->post(route('prodi.examination-results.finalize', $schedule), [
            'outcome' => 'passed_with_revision',
            'final_score' => '10',
            'notes' => 'Perbaiki bab 4.',
            'minutes' => UploadedFile::fake()->create('berita-acara.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $result = ExaminationResult::sole();

    expect($result->outcome)->toBe(ExaminationOutcome::PassedWithRevision)
        ->and($result->final_score)->toBe('79.00')
        ->and($result->rubric_version_id)->toBe($rubric->id)
        ->and($result->minutes_original_name)->toBe('berita-acara.pdf')
        ->and($student->notifications()->get()->pluck('data.message'))->toContain('examinationFinalized.passed_with_revision');

    Storage::disk('local')->assertExists($result->minutes_path);

    $this->actingAs($sekprodi)
        ->get(route('prodi.examination-results.minutes', $schedule))
        ->assertOk()
        ->assertDownload('berita-acara.pdf');

    $this->actingAs($assessors[0])
        ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 100, 100))
        ->assertSessionHasErrors(['scores' => __('validation.custom.assessment_finalized')]);

    $this->actingAs($student)
        ->get(route('mahasiswa.final-defense.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('registration.result.outcome', 'passed_with_revision')
            ->where('registration.result.final_score', 79));
});

test('a result is declared only once the schedule has started', function () {
    ['schedule' => $schedule, 'sekprodi' => $sekprodi] = startedDefense();
    $schedule->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);

    $this->actingAs($sekprodi)
        ->post(route('prodi.examination-results.finalize', $schedule), ['outcome' => 'passed'])
        ->assertSessionHasErrors(['outcome' => __('validation.custom.result_before_schedule')]);

    expect(ExaminationResult::count())->toBe(0);
});

test('scores wait for the schedule to start and results stay in the program', function () {
    ['schedule' => $schedule, 'assessors' => $assessors, 'rubric' => $rubric] = startedDefense();
    $schedule->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);

    $this->actingAs($assessors[0])
        ->put(route('dosen.assessments.store', $schedule), scoresFor($rubric, 80, 80))
        ->assertSessionHasErrors(['scores' => __('validation.custom.assessment_not_started')]);

    $outsider = userWithRole(Role::Sekprodi);
    $outsider->programScopes()->create(['study_program_id' => StudyProgram::factory()->create()->id, 'role' => Role::Sekprodi]);

    $this->actingAs($outsider)
        ->post(route('prodi.examination-results.finalize', $schedule), ['outcome' => 'passed'])
        ->assertForbidden();
});
