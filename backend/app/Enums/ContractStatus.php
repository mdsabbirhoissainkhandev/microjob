<?php

namespace App\Enums;

enum ContractStatus: string
{
    case PendingFunding      = 'pending_funding';
    case Active              = 'active';
    case Delivered           = 'delivered';
    case RevisionRequested   = 'revision_requested';
    case Completed           = 'completed';
    case Cancelled           = 'cancelled';
    case Disputed            = 'disputed';
}
