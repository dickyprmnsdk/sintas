<?php

use App\Enums\ApprovalStage;
use App\Enums\ExaminationOutcome;
use App\Enums\RegistrationStatus;
use App\Enums\TitleSubmissionStatus;
use App\Models\ActivityPeriod;
use App\Models\ExaminationResult;
use App\Models\GraduationDecision;
use App\Models\Registration;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoScenarioSeeder;
use Database\Seeders\ShowcaseJourneySeeder;
use Database\Seeders\WorkflowSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);
});

test('the demo data covers every stage of the process', function () {
    expect(TitleSubmission::where('status', TitleSubmissionStatus::Submitted)->count())->toBeGreaterThanOrEqual(1)
        ->and(Registration::where('status', RegistrationStatus::Submitted)->count())->toBeGreaterThanOrEqual(1)
        ->and(ExaminationResult::where('outcome', ExaminationOutcome::PassedWithRevision)->count())->toBe(2)
        ->and(ExaminationResult::where('outcome', ExaminationOutcome::Passed)->count())->toBe(5)
        ->and(GraduationDecision::whereNull('published_at')->count())->toBe(1);
});

test('every demo thesis at the final defense passed its proposal seminar first', function () {
    $theses = Thesis::query()->whereHas('stageApprovals', fn ($query) => $query->where('stage', ApprovalStage::FinalDefense))->get();

    expect($theses)->toHaveCount(4)
        ->and($theses->every(fn (Thesis $thesis): bool => $thesis->hasPassedProposalSeminar()))->toBeTrue();
});

test('demo accounts sign in and see work waiting for them', function () {
    $dosen = User::where('email', 'dosen@sintesa.test')->sole();
    $kaprodi = User::where('email', 'kaprodi@sintesa.test')->sole();
    $sekprodi = User::where('email', 'sekprodi@sintesa.test')->sole();

    $this->actingAs($kaprodi)->get(route('prodi.title-submissions.index'))
        ->assertInertia(fn (Assert $page) => $page->has('submissions.data', 1));
    $this->actingAs($dosen)->get(route('dosen.approval-requests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('requests.total', fn (int $total) => $total >= 1));
    $this->actingAs($dosen)->get(route('dosen.assessments.index'))
        ->assertInertia(fn (Assert $page) => $page->where('schedules.data', fn ($rows) => collect($rows)->contains(fn ($row) => $row['assessment'] !== null)));
    $this->actingAs($sekprodi)->get(route('prodi.registrations.index'))
        ->assertInertia(fn (Assert $page) => $page->has('registrations.data', 1));
    $this->actingAs($sekprodi)->get(route('prodi.graduation-decisions.index'))
        ->assertInertia(fn (Assert $page) => $page->has('decisions.data', 2)->where('sequenceReady', true));

    $this->post(route('logout'));
    $this->post(route('login.store'), ['login' => 'dosen@sintesa.test', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticated();
});

test('every seeded account, including synced lecturers and students, signs in with the demo password', function () {
    expect(User::count())->toBeGreaterThan(50)
        ->and(User::where('must_change_password', true)->exists())->toBeFalse()
        ->and(User::all()->every(fn (User $user): bool => Hash::check('password', $user->password)))->toBeTrue();

    $syncedStudent = User::where('username', '2023030001')->sole();

    $this->post(route('login.store'), ['login' => $syncedStudent->username, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($syncedStudent);
});

test('both study programs have their own kaprodi and sekprodi demo accounts', function (string $email, string $role, string $programCode) {
    $user = User::where('email', $email)->sole();

    expect($user->hasRole($role))->toBeTrue()
        ->and($user->programScopes()->where('role', $role)->sole()->studyProgram->code)->toBe($programCode);
})->with([
    'kaprodi S1' => ['kaprodi@sintesa.test', 'kaprodi', 'S1-MNJ'],
    'sekprodi S1' => ['sekprodi@sintesa.test', 'sekprodi', 'S1-MNJ'],
    'kaprodi D3' => ['kaprodi.d3@sintesa.test', 'kaprodi', 'D3-PBK'],
    'sekprodi D3' => ['sekprodi.d3@sintesa.test', 'sekprodi', 'D3-PBK'],
]);

test('the scenario seeder can run again without duplicating data', function () {
    $this->seed(DemoScenarioSeeder::class);

    expect(GraduationDecision::count())->toBe(2)
        ->and(ExaminationResult::count())->toBe(7);
});

test('the administrator sees example workflows with steps and approvers in Manajemen Langkah', function () {
    $this->seed(WorkflowSeeder::class);

    $workflows = Workflow::query()->with('steps.approvers')->get();

    expect($workflows)->toHaveCount(3)
        ->and($workflows->every(fn (Workflow $workflow): bool => $workflow->steps->isNotEmpty()
            && $workflow->steps->every(fn (WorkflowStep $step): bool => $step->approvers->isNotEmpty())))->toBeTrue();

    $this->actingAs(User::where('email', 'admin@sintesa.test')->sole())
        ->get(route('admin.workflows.index'))
        ->assertInertia(fn (Assert $page) => $page->where('workflows.total', 3));
});

test('the showcase student has finished every stage and sees content on each page', function () {
    $student = User::where('email', ShowcaseJourneySeeder::NIM.'@mhs.demo.sintesa.test')->sole();

    $this->actingAs($student);

    $this->get(route('mahasiswa.title.show'))->assertOk();
    $this->get(route('mahasiswa.yudisium.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('registration.graduation.decree_number', fn ($number) => filled($number)));

    $thesis = Thesis::whereHas('student', fn ($query) => $query->where('nim', ShowcaseJourneySeeder::NIM))->sole();

    expect($thesis->hasPassedProposalSeminar())->toBeTrue()
        ->and($thesis->conversations()->withCount('messages')->get()->every(fn ($conversation) => $conversation->messages_count >= 5))->toBeTrue()
        ->and(GraduationDecision::whereNotNull('published_at')->whereHas('registrations', fn ($query) => $query->where('thesis_id', $thesis->id))->exists())->toBeTrue();
});

test('the showcase seeder does not run twice for the same student', function () {
    $this->seed(ShowcaseJourneySeeder::class);

    expect(Thesis::whereHas('student', fn ($query) => $query->where('nim', ShowcaseJourneySeeder::NIM))->count())->toBe(1);
});

test('demo:showcase rebuilds the showcase student ready to register for the chosen stage', function (string $stage, ApprovalStage $type) {
    $student = User::where('email', ShowcaseJourneySeeder::NIM.'@mhs.demo.sintesa.test')->sole();

    $this->artisan('demo:showcase', ['tahap' => $stage])->assertSuccessful();

    $thesis = Thesis::whereHas('student', fn ($query) => $query->where('nim', ShowcaseJourneySeeder::NIM))->sole();
    $period = ActivityPeriod::where('study_program_id', $thesis->study_program_id)->where('type', $type)->oldest('id')->firstOrFail();

    expect(Registration::where('thesis_id', $thesis->id)->where('activity_period_id', $period->id)->exists())->toBeFalse();

    $files = $period->documentTypes->mapWithKeys(fn ($documentType) => [$documentType->id => UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf')])->all();

    $this->actingAs($student)
        ->post(route('mahasiswa.registrations.store', $period), ['files' => $files])
        ->assertSessionHasNoErrors();

    expect(Registration::where('thesis_id', $thesis->id)->where('activity_period_id', $period->id)->exists())->toBeTrue();
})->with([
    'seminar proposal' => ['sempro', ApprovalStage::ProposalSeminar],
    'sidang akhir' => ['sidang', ApprovalStage::FinalDefense],
    'yudisium' => ['yudisium', ApprovalStage::Yudisium],
]);

test('demo:showcase rejects an unknown stage', function () {
    $this->artisan('demo:showcase', ['tahap' => 'wisuda'])->assertFailed();
});

test('demo:showcase revisi leaves the defense passed with revision and the revision still to do', function () {
    $student = User::where('email', ShowcaseJourneySeeder::NIM.'@mhs.demo.sintesa.test')->sole();

    $this->artisan('demo:showcase', ['tahap' => 'revisi'])->assertSuccessful();

    $this->actingAs($student)->get(route('mahasiswa.revision.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.outcome', ExaminationOutcome::PassedWithRevision->value)
            ->where('result.notes', fn ($notes) => filled($notes))
            ->where('isComplete', false));
});
