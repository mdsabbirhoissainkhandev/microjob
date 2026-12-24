<?php

namespace App\Enums;

enum AccountType: string
{
    case Worker = 'worker';
    case Employer = 'employer';
    case Admin = 'admin';

    const WORKER = self::Worker;

    const EMPLOYER = self::Employer;

    const ADMIN = self::Admin;
}
