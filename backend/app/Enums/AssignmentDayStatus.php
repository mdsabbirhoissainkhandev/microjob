<?php

namespace App\Enums;

enum AssignmentDayStatus: string
{
    case Pending   = 'pending';
    case Submitted = 'submitted';
    case Approved  = 'approved';
    case Rejected  = 'rejected';

    const PENDING   = self::Pending;
    const SUBMITTED = self::Submitted;
    const APPROVED  = self::Approved;
    const REJECTED  = self::Rejected;
}
