<?php

namespace App\Enums;

enum UserRole: string
{
    case User    = 'user';
    case Admin   = 'admin';
    case Finance = 'finance';

    const USER    = self::User;
    const ADMIN   = self::Admin;
    const FINANCE = self::Finance;
}
