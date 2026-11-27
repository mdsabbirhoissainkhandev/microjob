<?php

namespace App\Enums;

enum DisputeStatus: string
{
    case Open            = 'open';
    case UnderReview     = 'under_review';
    case Resolved        = 'resolved';
    case ResolvedRelease = 'resolved_release';
    case ResolvedRefund  = 'resolved_refund';
    case ResolvedSplit   = 'resolved_split';

    const OPEN             = self::Open;
    const UNDER_REVIEW     = self::UnderReview;
    const RESOLVED         = self::Resolved;
    const RESOLVED_RELEASE = self::ResolvedRelease;
    const RESOLVED_REFUND  = self::ResolvedRefund;
    const RESOLVED_SPLIT   = self::ResolvedSplit;
}
