<?php

namespace App\Enums;

enum BugStatus: string
{
    case Open     = 'open';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Fixed    = 'fixed';

    const OPEN     = self::Open;
    const ACCEPTED = self::Accepted;
    const REJECTED = self::Rejected;
    const FIXED    = self::Fixed;
}
