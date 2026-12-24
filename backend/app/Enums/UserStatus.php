<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Banned = 'banned';

    const ACTIVE = self::Active;

    const SUSPENDED = self::Suspended;

    const BANNED = self::Banned;
}
