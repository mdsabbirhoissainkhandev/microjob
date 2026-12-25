<?php

namespace App\Enums;

enum LedgerDirection: string
{
    case Credit = 'credit';
    case Debit  = 'debit';

    const CREDIT = self::Credit;
    const DEBIT  = self::Debit;
}
