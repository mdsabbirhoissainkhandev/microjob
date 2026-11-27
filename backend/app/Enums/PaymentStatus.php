<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending   = 'pending';
    case Verified  = 'verified';
    case Validated = 'validated';
    case Failed    = 'failed';
    case Cancelled = 'cancelled';

    const PENDING   = self::Pending;
    const VERIFIED  = self::Verified;
    const VALIDATED = self::Validated;
    const FAILED    = self::Failed;
    const CANCELLED = self::Cancelled;
}
