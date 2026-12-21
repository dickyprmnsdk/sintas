<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    /** Waiting for the Sekprodi's verification. */
    case Submitted = 'submitted';

    /** Documents must be fixed; the student re-uploads and resubmits. */
    case RevisionRequested = 'revision_requested';

    case Verified = 'verified';
    case Rejected = 'rejected';

    /**
     * Decisions a Sekprodi can make on a submitted registration.
     *
     * @return list<self>
     */
    public static function decisions(): array
    {
        return [self::Verified, self::RevisionRequested, self::Rejected];
    }
}
