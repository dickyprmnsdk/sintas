<?php

namespace App\Enums;

enum TitleSubmissionStatus: string
{
    /** Waiting for the Kaprodi's decision. */
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Rejected = 'rejected';
    case Approved = 'approved';

    /**
     * Decisions a Kaprodi can make on a submitted title.
     *
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Approved, self::RevisionRequested, self::Rejected];
    }
}
