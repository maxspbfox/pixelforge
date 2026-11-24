<?php

namespace App\Enums;

use function PHPUnit\Framework\matches;

enum Quality: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
}
