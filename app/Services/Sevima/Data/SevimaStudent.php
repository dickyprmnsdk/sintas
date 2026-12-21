<?php

namespace App\Services\Sevima\Data;

/**
 * A student's identity as reported by SEVIMA.
 */
final readonly class SevimaStudent
{
    public function __construct(
        public string $sevimaId,
        public string $nim,
        public string $name,
        public ?string $email,
        public string $studyProgramCode,
        public ?int $entryYear,
        /** Photo URL, when the campus API provides one. */
        public ?string $photoUrl = null,
    ) {}
}
