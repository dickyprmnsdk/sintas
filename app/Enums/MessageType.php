<?php

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    /** A message with an attached file that is not a versioned draft. */
    case File = 'file';
    /** The student uploaded a draft version. */
    case Draft = 'draft';
    /** A supervisor's formal verdict on a draft version. */
    case DraftReview = 'draft_review';
    /** A supervisor's formal stage approval ("ACC"). */
    case Approval = 'approval';
}
