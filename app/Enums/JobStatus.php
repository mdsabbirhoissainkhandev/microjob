<?php

namespace App\Enums;

enum JobStatus: string
{
    case Draft          = 'draft';
    case PendingReview  = 'pending_review';
    case Open           = 'open';
    case InProgress     = 'in_progress';
    case Completed      = 'completed';
    case Cancelled      = 'cancelled';
    case Rejected       = 'rejected';
    case Expired        = 'expired';
}
