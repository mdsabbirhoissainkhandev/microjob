<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case PendingFunding = 'pending_funding';

    // Uppercase aliases used in legacy code
    const DRAFT = self::Draft;

    const PENDING_APPROVAL = self::PendingApproval;

    const ACTIVE = self::Active;

    const COMPLETED = self::Completed;

    const CANCELLED = self::Cancelled;

    const REJECTED = self::Rejected;

    const PENDING_FUNDING = self::PendingFunding;
}
