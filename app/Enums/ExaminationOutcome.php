<?php

namespace App\Enums;

enum ExaminationOutcome: string
{
    case Passed = 'passed';

    /** Passed, but revisions must be approved by both supervisors (Fase 4). */
    case PassedWithRevision = 'passed_with_revision';

    case Failed = 'failed';
}
