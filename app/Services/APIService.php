<?php

namespace App\Services;

use App\DTO\ImageDto;
use App\DTO\PaginationDto;
use App\Enums\ErrorCode;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class APIService
{
    /**
     * @return array|mixed
     *
     * @throws ConnectionException
     */
    public function image(ImageDto $imageDto, string $idempotencyKey): mixed
    {
        try {
            $response = Http::withToken($this->apiKey())
                ->asJson()
                ->withHeaders([
                    'Idempotency-Key' => $idempotencyKey,
                ])
                ->post($this->url('generations'), $imageDto->data());
        } catch (ConnectionException $exception) {
            throw new RetryableAPIException(message: $exception->getMessage(), previous: $exception);
        }

        $this->handleError($response);

        if (blank($response->json('id'))) {
            throw new RetryableAPIException(message: 'Generation id is missing in the response');
        }

        return $response->json();
    }

    /**
     * @return array|mixed
     *
     * @throws ConnectionException
     */
    public function find(string $id): mixed
    {
        $response = Http::withToken($this->apiKey())
            ->asJson()
            ->get($this->url("generations/{$id}"));

        $this->handleError($response);

        return $response->json();
    }

    /**
     * @return array|mixed
     *
     * @throws ConnectionException
     */
    public function all(PaginationDto $paginationDto): mixed
    {
        $queryString = $paginationDto->queryString();

        $response = Http::withToken($this->apiKey())
            ->asJson()
            ->get($this->url("generations?{$queryString}"));

        $this->handleError($response);

        return $response->json();
    }

    public function price()
    {
        $response = Http::asJson()
            ->get($this->url('pricing'));

        $this->handleError($response);

        return $response->json();
    }

    /**
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    protected function handleError($response): void
    {
        if ($response->successful()) {
            return;
        }

        $message = $response->json('error.message') ?? 'Unknown error';
        $code = $response->json('error.code');

        if (in_array($code, ErrorCode::values(ErrorCode::retryableCodes()), true)) {
            $retryAfter = $response->header('retry-after');

            throw new RetryableAPIException(
                message: $message,
                retryAfter: $retryAfter ? (int) $retryAfter : null,
                apiCode: $code,
            );
        }

        if (in_array($code, ErrorCode::values(ErrorCode::nonRetryableCodes()), true)) {
            throw new NonRetryableApiException(message: $message, apiCode: $code);
        }

        if ($response->status() === Response::HTTP_TOO_MANY_REQUESTS || $response->serverError()) {
            $retryAfter = $response->header('retry-after');

            throw new RetryableAPIException(
                message: $message,
                retryAfter: $retryAfter ? (int) $retryAfter : null,
                apiCode: $code,
            );
        }

        throw new NonRetryableApiException(message: $message, apiCode: $code);
    }

    protected function apiKey(): string
    {
        return config('pixelforge.api_key');
    }

    protected function url($path): string
    {
        return config('pixelforge.url').'/'.$path;
    }
}
