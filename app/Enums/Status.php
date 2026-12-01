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

    public function isFinal(): bool
    {
        return in_array($this, self::finalStatuses(), true);
    }

    public function canTransitionTo(Status $nextStatus): bool
    {
        return $nextStatus->rank() > $this->rank();
    }

    protected function rank(): int
    {
        return match ($this) {
            self::PENDING => 0,
            self::QUEUED => 1,
            self::PROCESSING => 2,
            self::SUCCEEDED, self::FAILED => 3,
        };
    }
}
