<?php

namespace App\Enums;

enum Status: string
{
    case PENDING = 'pending';

    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
}
