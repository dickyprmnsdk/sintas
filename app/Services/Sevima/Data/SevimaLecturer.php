<?php

namespace App\Services\Sevima\Data;

/**
 * A lecturer as reported by SEVIMA.
 */
final readonly class SevimaLecturer
{
    public function __construct(
        public string $sevimaId,
        public ?string $nip,
        public ?string $nidn,
        public string $name,
        public ?string $email,
        /** Home study program code, when known. */
        public ?string $studyProgramCode,
        /** Photo URL, when the campus API provides one. */
        public ?string $photoUrl = null,
    ) {}
}
