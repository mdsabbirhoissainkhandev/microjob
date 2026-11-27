<?php

namespace App\Enums;

enum RewardStatus: string
{
    case Pending  = 'pending';
    case Approved = 'approved';
    case Released = 'released';

    const PENDING  = self::Pending;
    const APPROVED = self::Approved;
    const RELEASED = self::Released;
}
