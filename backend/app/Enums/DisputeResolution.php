<?php

namespace App\Enums;

enum DisputeResolution: string
{
    case ReleaseToTester  = 'release_to_tester';
    case RefundToOwner    = 'refund_to_owner';
    case Split            = 'split';

    const RELEASE_TO_TESTER = self::ReleaseToTester;
    const REFUND_TO_OWNER   = self::RefundToOwner;
    const SPLIT             = self::Split;
}
