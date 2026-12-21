<?php

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\ApprovalStage;
use App\Enums\EducationLevel;
use App\Enums\ExaminationOutcome;
use App\Enums\FinancialStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\AcademicSnapshot;
use App\Models\ActivityPeriod;
use App\Models\Conversation;
use App\Models\Lecturer;
use App\Models\Registration;
use App\Models\RequirementRuleVersion;
use App\Models\RubricVersion;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role as SpatieRole;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create a user holding the given account roles, seeding roles and permissions first.
 */
function userWithRole(Role ...$roles): User
{
    if (SpatieRole::query()->doesntExist()) {
        test()->seed(RolesAndPermissionsSeeder::class);
    }

    $user = User::factory()->create();
    $user->assignRole(array_map(fn (Role $role): string => $role->value, $roles));

    return $user;
}

/**
 * A student account linked to student data, with a title-submission rule
 * (GPA ≥ 2.75, credits ≥ 120, cleared finances, active) and academic data
 * that meets it unless overridden.
 *
 * @param  array<string, mixed>  $snapshot
 */
function studentAccount(array $snapshot = []): User
{
    $user = userWithRole(Role::Mahasiswa);
    $student = Student::factory()->for($user)->create();

    RequirementRuleVersion::factory()->create(['study_program_id' => $student->study_program_id]);
    AcademicSnapshot::factory()->for($student)->create([
        'gpa' => 3.20,
        'credits_earned' => 130,
        'financial_status' => FinancialStatus::Cleared,
        'academic_status' => 'aktif',
        ...$snapshot,
    ]);

    return $user;
}

/**
 * A lecturer account acting as Kaprodi for the given study program.
 */
function kaprodiFor(int $studyProgramId): User
{
    $kaprodi = userWithRole(Role::Dosen, Role::Kaprodi);
    $kaprodi->programScopes()->create(['study_program_id' => $studyProgramId, 'role' => Role::Kaprodi]);

    return $kaprodi;
}

/**
 * A student with an approved S1 title and two supervisors who have accounts,
 * assigned through the real action so their conversations exist.
 *
 * @return array{student: User, supervisor1: User, supervisor2: User, thesis: Thesis, conversation1: Conversation, conversation2: Conversation}
 */
function supervisedThesis(EducationLevel $level = EducationLevel::S1): array
{
    $student = studentAccount();
    $student->student->studyProgram->update(['level' => $level]);

    $thesis = Thesis::factory()->withApprovedTitle()->create(['student_id' => $student->student->id]);

    $supervisor1 = userWithRole(Role::Dosen);
    $supervisor2 = userWithRole(Role::Dosen);
    $lecturer1 = Lecturer::factory()->create(['user_id' => $supervisor1->id]);
    $lecturer2 = Lecturer::factory()->create(['user_id' => $supervisor2->id]);

    app(AssignSupervisors::class)->handle(
        $thesis,
        kaprodiFor($thesis->study_program_id),
        [1 => $lecturer1->id, 2 => $lecturer2->id],
        null,
    );

    $conversations = $thesis->conversations()->with('supervisorAssignment')->get()->keyBy(fn ($conversation) => $conversation->supervisorAssignment->position);

    return [
        'student' => $student,
        'supervisor1' => $supervisor1,
        'supervisor2' => $supervisor2,
        'thesis' => $thesis,
        'conversation1' => $conversations[1],
        'conversation2' => $conversations[2],
    ];
}

/**
 * A finalized proposal seminar of the thesis with the given outcome.
 */
function proposalSeminarResult(Thesis $thesis, ExaminationOutcome $outcome = ExaminationOutcome::Passed): void
{
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::ProposalSeminar]);
    $registration = Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $rubric = RubricVersion::query()->firstOrCreate(['type' => ApprovalStage::ProposalSeminar, 'study_program_id' => null, 'version' => 1], ['passing_score' => 65]);
    $schedule = Schedule::factory()->create(['registration_id' => $registration->id, 'rubric_version_id' => $rubric->id, 'published_at' => now()]);

    $schedule->result()->create([
        'rubric_version_id' => $rubric->id,
        'final_score' => $outcome === ExaminationOutcome::Failed ? 50 : 80,
        'outcome' => $outcome,
        'finalized_at' => now(),
    ]);
}

/**
 * A finalized final defense of the thesis with the given outcome.
 */
function defenseOutcome(Thesis $thesis, ExaminationOutcome $outcome): void
{
    $period = ActivityPeriod::factory()->create(['study_program_id' => $thesis->study_program_id, 'type' => ApprovalStage::FinalDefense]);
    $registration = Registration::factory()->create(['activity_period_id' => $period->id, 'thesis_id' => $thesis->id, 'status' => RegistrationStatus::Verified]);
    $rubric = RubricVersion::query()->firstOrCreate(['type' => ApprovalStage::FinalDefense, 'study_program_id' => null, 'version' => 1], ['passing_score' => 70]);
    $schedule = Schedule::factory()->create(['registration_id' => $registration->id, 'rubric_version_id' => $rubric->id, 'published_at' => now()]);
    $schedule->result()->create(['rubric_version_id' => $rubric->id, 'final_score' => 80, 'outcome' => $outcome, 'finalized_at' => now()]);
}
