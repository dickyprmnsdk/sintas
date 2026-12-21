<?php

namespace App\Services\Sevima\Data;

use App\Enums\EducationLevel;

/**
 * A study program as reported by SEVIMA.
 */
final readonly class SevimaStudyProgram
{
    public function __construct(
        public string $sevimaId,
        public string $code,
        public string $name,
        public EducationLevel $level,
    ) {}
}
