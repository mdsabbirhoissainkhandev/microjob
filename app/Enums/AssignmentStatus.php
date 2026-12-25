<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case Accepted  = 'accepted';
    case Active    = 'active';
    case Submitted = 'submitted';
    case Approved  = 'approved';
    case Rejected  = 'rejected';

    const ACCEPTED  = self::Accepted;
    const ACTIVE    = self::Active;
    const SUBMITTED = self::Submitted;
    const APPROVED  = self::Approved;
    const REJECTED  = self::Rejected;
}
