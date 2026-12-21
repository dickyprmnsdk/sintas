<?php

namespace App\Services\Sevima;

use App\Services\Sevima\Data\SevimaAcademicRecord;
use App\Services\Sevima\Data\SevimaLecturer;
use App\Services\Sevima\Data\SevimaStudent;
use App\Services\Sevima\Data\SevimaStudyProgram;

/**
 * Read-only source of campus data from SEVIMA.
 *
 * The official SEVIMA API contract has not been provided yet, so only a demo
 * implementation exists. A real HTTP implementation must map the campus's
 * documented fields onto these value objects without changing callers.
 */
interface SevimaClient
{
    /**
     * Whether the data is synthetic and must never drive real decisions.
     */
    public function isDemo(): bool;

    /**
     * @return iterable<SevimaStudyProgram>
     */
    public function studyPrograms(): iterable;

    /**
     * @return iterable<SevimaLecturer>
     */
    public function lecturers(): iterable;

    /**
     * @return iterable<SevimaStudent>
     */
    public function students(): iterable;

    /**
     * @return iterable<SevimaAcademicRecord>
     */
    public function academicRecords(): iterable;
}
