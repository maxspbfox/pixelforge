<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class RetryableAPIException extends Exception
{
    public function __construct(
        string $message = '',
        int $code = 0,
        protected ?int $retryAfter = null,
        protected ?string $apiCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    public function getApiCode(): ?string
    {
        return $this->apiCode;
    }
}
