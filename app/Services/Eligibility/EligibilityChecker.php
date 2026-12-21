<?php

namespace App\Services\Eligibility;

use App\Enums\EligibilityStatus;
use App\Enums\FinancialStatus;
use App\Enums\RequirementStage;
use App\Models\AcademicSnapshot;
use App\Models\RequirementRuleVersion;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Decides whether a student meets a stage's requirements, following
 * PLANNING.md section 4.3:
 *
 * 1. no linked student, no rule, or no data  => unverified
 * 2. data older than the rule allows         => needs refresh
 * 3. any requirement proven not met          => not eligible
 * 4. any requirement without a source value  => unverified
 * 5. otherwise                               => eligible
 *
 * Always call this on the server when an action is submitted, not only
 * when a page is shown.
 */
class EligibilityChecker
{
    /**
     * Academic status that counts as "active" in SEVIMA data.
     */
    private const ACTIVE_STATUS = 'aktif';

    public function checkUser(User $user, RequirementStage $stage): EligibilityResult
    {
        $student = $user->student;

        if ($student === null) {
            return new EligibilityResult(EligibilityStatus::Unverified, EligibilityResult::REASON_NO_STUDENT);
        }

        return $this->check($student, $stage);
    }

    public function check(Student $student, RequirementStage $stage): EligibilityResult
    {
        $rule = RequirementRuleVersion::current($student->study_program_id, $stage);

        if ($rule === null) {
            return new EligibilityResult(EligibilityStatus::Unverified, EligibilityResult::REASON_NO_RULE);
        }

        $snapshot = $student->latestAcademicSnapshot;

        if ($snapshot === null) {
            return new EligibilityResult(EligibilityStatus::Unverified, EligibilityResult::REASON_NO_DATA, rule: $rule);
        }

        $items = $this->evaluate($rule, $snapshot);

        if ($snapshot->synced_at->lt(CarbonImmutable::now()->subDays($rule->max_data_age_days))) {
            return new EligibilityResult(EligibilityStatus::NeedsRefresh, EligibilityResult::REASON_STALE_DATA, $items, $rule, $snapshot);
        }

        $statuses = array_map(fn (EligibilityItem $item): string => $item->status, $items);

        return match (true) {
            in_array(EligibilityItem::FAILED, $statuses, true) => new EligibilityResult(
                EligibilityStatus::NotEligible,
                EligibilityResult::REASON_REQUIREMENTS_NOT_MET,
                $items,
                $rule,
                $snapshot,
            ),
            in_array(EligibilityItem::UNKNOWN, $statuses, true) => new EligibilityResult(
                EligibilityStatus::Unverified,
                EligibilityResult::REASON_MISSING_VALUES,
                $items,
                $rule,
                $snapshot,
            ),
            default => new EligibilityResult(EligibilityStatus::Eligible, null, $items, $rule, $snapshot),
        };
    }

    /**
     * @return list<EligibilityItem>
     */
    private function evaluate(RequirementRuleVersion $rule, AcademicSnapshot $snapshot): array
    {
        $items = [];

        if ($rule->min_gpa !== null) {
            $items[] = new EligibilityItem(
                'gpa',
                $this->compareAtLeast($snapshot->gpa === null ? null : (float) $snapshot->gpa, (float) $rule->min_gpa),
                $snapshot->gpa,
                $rule->min_gpa,
            );
        }

        if ($rule->min_credits !== null) {
            $items[] = new EligibilityItem(
                'credits',
                $this->compareAtLeast($snapshot->credits_earned, $rule->min_credits),
                $snapshot->credits_earned,
                $rule->min_credits,
            );
        }

        foreach (['d' => $rule->max_d_grades, 'e' => $rule->max_e_grades] as $grade => $maximum) {
            if ($maximum !== null) {
                $actual = $snapshot->{"{$grade}_grades_count"};

                $items[] = new EligibilityItem(
                    "{$grade}_grades",
                    $actual === null ? EligibilityItem::UNKNOWN : ($actual <= $maximum ? EligibilityItem::PASSED : EligibilityItem::FAILED),
                    $actual,
                    $maximum,
                );
            }
        }

        if ($rule->requires_financial_clearance) {
            $items[] = new EligibilityItem(
                'financial',
                match ($snapshot->financial_status) {
                    null => EligibilityItem::UNKNOWN,
                    FinancialStatus::Cleared => EligibilityItem::PASSED,
                    FinancialStatus::Outstanding => EligibilityItem::FAILED,
                },
                $snapshot->financial_status?->value,
                FinancialStatus::Cleared->value,
            );
        }

        if ($rule->requires_active_status) {
            $items[] = new EligibilityItem(
                'academic_status',
                match ($snapshot->academic_status) {
                    null => EligibilityItem::UNKNOWN,
                    self::ACTIVE_STATUS => EligibilityItem::PASSED,
                    default => EligibilityItem::FAILED,
                },
                $snapshot->academic_status,
                self::ACTIVE_STATUS,
            );
        }

        return $items;
    }

    private function compareAtLeast(int|float|null $actual, int|float $minimum): string
    {
        if ($actual === null) {
            return EligibilityItem::UNKNOWN;
        }

        return $actual >= $minimum ? EligibilityItem::PASSED : EligibilityItem::FAILED;
    }
}
