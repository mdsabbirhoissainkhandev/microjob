<?php

namespace App\Enums;

enum WithdrawalMethod: string
{
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank  = 'bank';

    const BKASH = self::Bkash;
    const NAGAD = self::Nagad;
    const BANK  = self::Bank;
}
