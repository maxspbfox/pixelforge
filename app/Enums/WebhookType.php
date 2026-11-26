<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum WebhookType: string
{
    use EnumValues;

    case GENERATION_PROCESSING = 'generation.processing';
    case GENERATION_SUCCEEDED = 'generation.succeeded';
    case GENERATION_FAILED = 'generation.failed';
    case PING = 'ping';

    public static function processableEvents(): array
    {
        return [
            self::GENERATION_PROCESSING,
            self::GENERATION_SUCCEEDED,
            self::GENERATION_FAILED,
        ];
    }
}
