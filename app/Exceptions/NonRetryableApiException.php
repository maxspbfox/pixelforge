<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class NonRetryableApiException extends Exception
{
    public function __construct(
        string $message = '',
        int $code = 0,
        protected ?string $apiCode = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getApiCode(): ?string
    {
        return $this->apiCode;
    }
}
