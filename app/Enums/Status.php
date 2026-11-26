<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum Status: string
{
    use EnumValues;

    case PENDING = 'pending';

    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';

    public static function finalStatuses(): array
    {
        return [
            self::SUCCEEDED,
            self::FAILED,
        ];
    }
}
