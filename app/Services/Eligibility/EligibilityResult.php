<?php

namespace App\Services\Eligibility;

use App\Enums\EligibilityStatus;
use App\Models\AcademicSnapshot;
use App\Models\RequirementRuleVersion;

/**
 * Outcome of checking one student against one rule version.
 */
final readonly class EligibilityResult
{
    /** The account is not linked to any student record. */
    public const REASON_NO_STUDENT = 'no_student';

    /** The study program has no rule for this stage yet. */
    public const REASON_NO_RULE = 'no_rule';

    /** No academic data has been synced for the student. */
    public const REASON_NO_DATA = 'no_data';

    /** The synced data is older than the rule allows. */
    public const REASON_STALE_DATA = 'stale_data';

    /** Some requirement has no value in the source data. */
    public const REASON_MISSING_VALUES = 'missing_values';

    /** At least one requirement is proven not met. */
    public const REASON_REQUIREMENTS_NOT_MET = 'requirements_not_met';

    /**
     * @param  list<EligibilityItem>  $items
     */
    public function __construct(
        public EligibilityStatus $status,
        public ?string $reason,
        public array $items = [],
        public ?RequirementRuleVersion $rule = null,
        public ?AcademicSnapshot $snapshot = null,
    ) {}

    public function isEligible(): bool
    {
        return $this->status === EligibilityStatus::Eligible;
    }

    /**
     * For a stage the study program may leave without a rule (such as the
     * final defense), no rule means nothing extra holds the student back.
     */
    public function passesOptionalRule(): bool
    {
        return $this->isEligible() || $this->reason === self::REASON_NO_RULE;
    }

    /**
     * @return array{
     *     status: string,
     *     reason: string|null,
     *     items: list<array{requirement: string, status: string, actual: string|int|null, required: string|int|null}>,
     *     rule: array{version: int, max_data_age_days: int}|null,
     *     snapshot: array{synced_at: string, academic_period_code: string|null}|null
     * }
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'reason' => $this->reason,
            'items' => array_map(fn (EligibilityItem $item): array => $item->toArray(), $this->items),
            'rule' => $this->rule === null ? null : [
                'version' => $this->rule->version,
                'max_data_age_days' => $this->rule->max_data_age_days,
            ],
            'snapshot' => $this->snapshot === null ? null : [
                'synced_at' => $this->snapshot->synced_at->toIso8601String(),
                'academic_period_code' => $this->snapshot->academic_period_code,
            ],
        ];
    }
}
