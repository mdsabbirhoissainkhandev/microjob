<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active    = 'active';
    case Suspended = 'suspended';

    const ACTIVE    = self::Active;
    const SUSPENDED = self::Suspended;
}
