<?php

namespace App\Enums;

enum BugSeverity: string
{
    case Low      = 'low';
    case Medium   = 'medium';
    case High     = 'high';
    case Critical = 'critical';

    const LOW      = self::Low;
    const MEDIUM   = self::Medium;
    const HIGH     = self::High;
    const CRITICAL = self::Critical;
}
