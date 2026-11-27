<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Pending   = 'pending';
    case Accepted  = 'accepted';
    case Rejected  = 'rejected';
    case Withdrawn = 'withdrawn';

    const PENDING   = self::Pending;
    const ACCEPTED  = self::Accepted;
    const REJECTED  = self::Rejected;
    const WITHDRAWN = self::Withdrawn;
}
