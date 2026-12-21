<?php

namespace App\Services\Eligibility;

/**
 * The result of one requirement, e.g. "GPA 3.12 against a minimum of 2.75".
 */
final readonly class EligibilityItem
{
    public const PASSED = 'passed';

    public const FAILED = 'failed';

    /** The source has no value, so the requirement cannot be judged. */
    public const UNKNOWN = 'unknown';

    public function __construct(
        /** gpa | credits | financial | academic_status */
        public string $requirement,
        /** passed | failed | unknown */
        public string $status,
        public string|int|null $actual,
        public string|int|null $required,
    ) {}

    /**
     * @return array{requirement: string, status: string, actual: string|int|null, required: string|int|null}
     */
    public function toArray(): array
    {
        return [
            'requirement' => $this->requirement,
            'status' => $this->status,
            'actual' => $this->actual,
            'required' => $this->required,
        ];
    }
}
