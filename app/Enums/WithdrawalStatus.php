<?php

namespace App\Enums;

enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case Approved  = 'approved';
    case Rejected  = 'rejected';
    case Completed = 'completed';

    const REQUESTED = self::Requested;
    const APPROVED  = self::Approved;
    const REJECTED  = self::Rejected;
    const COMPLETED = self::Completed;
}
