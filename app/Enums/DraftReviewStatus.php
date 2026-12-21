<?php

namespace App\Enums;

enum DraftReviewStatus: string
{
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';
}
