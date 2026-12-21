<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    /** Finished, but some records could not be imported. */
    case PartiallyFailed = 'partially_failed';
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return in_array($this, [self::Succeeded, self::PartiallyFailed, self::Failed], true);
    }
}
