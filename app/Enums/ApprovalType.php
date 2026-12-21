<?php

namespace App\Enums;

/**
 * How many approvers of a workflow step must approve before it moves on.
 */
enum ApprovalType: string
{
    /** One approver is enough. */
    case Any = 'any';

    /** Every approver must approve. */
    case All = 'all';
}
