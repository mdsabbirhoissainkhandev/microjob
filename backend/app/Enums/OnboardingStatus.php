<?php

namespace App\Enums;

enum OnboardingStatus: string
{
    case Incomplete = 'incomplete';
    case Completed = 'completed';

    const INCOMPLETE = self::Incomplete;

    const COMPLETED = self::Completed;
}
