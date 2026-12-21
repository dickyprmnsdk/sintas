<?php

use App\Enums\EligibilityStatus;
use App\Enums\FinancialStatus;
use App\Enums\RequirementStage;
use App\Models\AcademicSnapshot;
use App\Models\RequirementRuleVersion;
use App\Models\Student;
use App\Models\User;
use App\Services\Eligibility\EligibilityChecker;
use App\Services\Eligibility\EligibilityResult;

/**
 * A student with a strict-enough rule (GPA ≥ 2.75, credits ≥ 120, cleared
 * finances, active status, data ≤ 7 days) and an academic snapshot.
 *
 * @param  array<string, mixed>  $snapshot
 */
function studentWithAcademicData(array $snapshot = []): Student
{
    $student = Student::factory()->create();

    RequirementRuleVersion::factory()->create(['study_program_id' => $student->study_program_id]);

    AcademicSnapshot::factory()->for($student)->create([
        'gpa' => 3.20,
        'credits_earned' => 130,
        'financial_status' => FinancialStatus::Cleared,
        'academic_status' => 'aktif',
        'synced_at' => now(),
        ...$snapshot,
    ]);

    return $student;
}

function checkEligibility(Student $student): EligibilityResult
{
    return app(EligibilityChecker::class)->check($student->fresh(), RequirementStage::TitleSubmission);
}

test('a student meeting every requirement is eligible, including exactly the minimum', function () {
    $result = checkEligibility(studentWithAcademicData(['gpa' => 2.75, 'credits_earned' => 120]));

    expect($result->status)->toBe(EligibilityStatus::Eligible)
        ->and($result->reason)->toBeNull()
        ->and(collect($result->items)->pluck('status')->unique()->all())->toBe(['passed']);
});

test('a requirement proven unmet makes the student not eligible', function (array $snapshot, string $failedRequirement) {
    $result = checkEligibility(studentWithAcademicData($snapshot));

    expect($result->status)->toBe(EligibilityStatus::NotEligible)
        ->and($result->reason)->toBe(EligibilityResult::REASON_REQUIREMENTS_NOT_MET)
        ->and(collect($result->items)->firstWhere('status', 'failed')->requirement)->toBe($failedRequirement);
})->with([
    'GPA below minimum' => [['gpa' => 2.74], 'gpa'],
    'credits below minimum' => [['credits_earned' => 119], 'credits'],
    'outstanding finances' => [['financial_status' => FinancialStatus::Outstanding], 'financial'],
    'on leave' => [['academic_status' => 'cuti'], 'academic_status'],
]);

test('a missing value is not treated as failing', function () {
    $result = checkEligibility(studentWithAcademicData(['financial_status' => null]));

    expect($result->status)->toBe(EligibilityStatus::Unverified)
        ->and($result->reason)->toBe(EligibilityResult::REASON_MISSING_VALUES);
});

test('a proven failure outweighs a missing value', function () {
    $result = checkEligibility(studentWithAcademicData(['gpa' => 2.00, 'financial_status' => null]));

    expect($result->status)->toBe(EligibilityStatus::NotEligible);
});

test('data older than the rule allows needs refreshing instead of rejecting', function () {
    $result = checkEligibility(studentWithAcademicData(['gpa' => 2.00, 'synced_at' => now()->subDays(8)]));

    expect($result->status)->toBe(EligibilityStatus::NeedsRefresh)
        ->and($result->reason)->toBe(EligibilityResult::REASON_STALE_DATA);
});

test('students without data, without a rule, or without a linked record cannot be verified', function () {
    $withoutData = Student::factory()->create();
    RequirementRuleVersion::factory()->create(['study_program_id' => $withoutData->study_program_id]);

    $withoutRule = Student::factory()->create();
    AcademicSnapshot::factory()->for($withoutRule)->create();

    $checker = app(EligibilityChecker::class);

    expect(checkEligibility($withoutData)->reason)->toBe(EligibilityResult::REASON_NO_DATA)
        ->and(checkEligibility($withoutRule)->reason)->toBe(EligibilityResult::REASON_NO_RULE)
        ->and($checker->checkUser(User::factory()->create(), RequirementStage::TitleSubmission)->reason)
        ->toBe(EligibilityResult::REASON_NO_STUDENT);
});

test('the newest rule version is applied', function () {
    $student = studentWithAcademicData(['gpa' => 2.60]);
    RequirementRuleVersion::factory()->create([
        'study_program_id' => $student->study_program_id,
        'version' => 2,
        'min_gpa' => 2.50,
    ]);

    $result = checkEligibility($student);

    expect($result->status)->toBe(EligibilityStatus::Eligible)
        ->and($result->rule->version)->toBe(2);
});

test('requirements left empty in the rule are not checked', function () {
    $student = Student::factory()->create();
    RequirementRuleVersion::factory()->create([
        'study_program_id' => $student->study_program_id,
        'min_gpa' => null,
        'min_credits' => null,
        'requires_financial_clearance' => false,
    ]);
    AcademicSnapshot::factory()->for($student)->create(['gpa' => 1.50, 'financial_status' => null]);

    $result = checkEligibility($student);

    expect($result->status)->toBe(EligibilityStatus::Eligible)
        ->and(collect($result->items)->pluck('requirement')->all())->toBe(['academic_status']);
});

test('the yudisium rule limits D and E grades', function (?int $dGrades, ?int $eGrades, EligibilityStatus $expected) {
    $student = studentWithAcademicData(['d_grades_count' => $dGrades, 'e_grades_count' => $eGrades]);
    RequirementRuleVersion::factory()->create([
        'study_program_id' => $student->study_program_id,
        'stage' => RequirementStage::Yudisium,
        'min_gpa' => 2.75,
        'max_d_grades' => 1,
        'max_e_grades' => 0,
    ]);

    $result = app(EligibilityChecker::class)->check($student->fresh(), RequirementStage::Yudisium);

    expect($result->status)->toBe($expected)
        ->and(collect($result->items)->pluck('requirement')->all())->toContain('d_grades', 'e_grades');
})->with([
    'one D and no E' => [1, 0, EligibilityStatus::Eligible],
    'two D grades' => [2, 0, EligibilityStatus::NotEligible],
    'one E grade' => [0, 1, EligibilityStatus::NotEligible],
    'grade counts not provided' => [null, null, EligibilityStatus::Unverified],
]);
