<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum ErrorCode: string
{
    use EnumValues;

    case INVALID_API_KEY = 'invalid_api_key';
    case VALIDATION_FAILED = 'validation_failed';
    case CONTENT_POLICY_VIOLATION = 'content_policy_violation';
    case NOT_FOUND = 'not_found';
    case IDEMPOTENCY_KEY_REUSED = 'idempotency_key_reused';
    case RATE_LIMIT_EXCEEDED = 'rate_limit_exceeded';
    case CONCURRENCY_LIMIT_EXCEEDED = 'concurrency_limit_exceeded';
    case DAILY_LIMIT_EXCEEDED = 'daily_limit_exceeded';
    case OVERLOADED = 'overloaded';
    case DATE_RANGE_TOO_LONG = 'date_range_too_long';

    case SUBMIT_FAILED = 'submit_failed';
    case UNKNOWN_CODE = 'unknown_code';

    public static function retryableCodes(): array
    {
        return [
            self::RATE_LIMIT_EXCEEDED,
            self::CONCURRENCY_LIMIT_EXCEEDED,
            self::OVERLOADED,
        ];
    }

    /**
     * A free slot is a matter of time, unlike an outage.
     */
    public static function waitableCodes(): array
    {
        return [
            self::RATE_LIMIT_EXCEEDED,
            self::CONCURRENCY_LIMIT_EXCEEDED,
        ];
    }

    public static function nonRetryableCodes(): array
    {
        return [
            self::CONTENT_POLICY_VIOLATION,
            self::DAILY_LIMIT_EXCEEDED,
            self::DATE_RANGE_TOO_LONG,
            self::VALIDATION_FAILED,
            self::INVALID_API_KEY,
            self::IDEMPOTENCY_KEY_REUSED,
            self::NOT_FOUND,
        ];
    }
}
