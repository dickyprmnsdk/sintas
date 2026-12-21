<?php

namespace App\Services\Sevima\Data;

use App\Enums\FinancialStatus;
use Carbon\CarbonInterface;

/**
 * A student's academic and financial standing as reported by SEVIMA.
 * Null fields mean the value is not available from the source. The D/E
 * grade counts are only filled by the demo client until the campus provides
 * the official field.
 */
final readonly class SevimaAcademicRecord
{
    public function __construct(
        public string $studentSevimaId,
        public ?float $gpa,
        public ?int $creditsEarned,
        public ?string $academicStatus,
        public ?FinancialStatus $financialStatus,
        public ?string $academicPeriodCode,
        public ?CarbonInterface $sourceUpdatedAt,
        public ?int $dGradesCount = null,
        public ?int $eGradesCount = null,
    ) {}
}
