<?php

namespace App\Enums;

enum WorkflowStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
