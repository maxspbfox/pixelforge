<?php

namespace App\Services;

use App\DTO\ImageDto;
use App\DTO\PaginationDto;
use App\Enums\ErrorCode;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class APIService
{
    public const string PRICES_CACHE_KEY = 'prices';

    public const string LAST_PRICES_CACHE_KEY = 'prices:last';

    public const int PRICES_CACHE_SECONDS = 600;

    public const int LAST_PRICES_CACHE_SECONDS = 60;

    protected function client(int $connectionTimeout = 5, int $timeout = 10): PendingRequest
    {
        return Http::withToken($this->apiKey())
            ->connectTimeout($connectionTimeout)
            ->timeout($timeout)
            ->asJson();
    }

    /**
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    public function image(ImageDto $imageDto, string $idempotencyKey): mixed
    {
        try {
            $response = $this->client(5, 30)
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
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    public function find(string $id): mixed
    {
        try {
            $response = $this->client()
                ->get($this->url("generations/{$id}"));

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
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    public function all(PaginationDto $paginationDto): array
    {
        $queryString = $paginationDto->queryString();

        try {
            $response = $this->client()
                ->get($this->url("generations?{$queryString}"));

        } catch (ConnectionException $exception) {
            throw new RetryableAPIException(message: $exception->getMessage(), previous: $exception);
        }

        $this->handleError($response);

        if (! is_array($response->json('data'))) {
            throw new RetryableAPIException(message: 'Generation list is missing in the response');
        }

        return $response->json();
    }

    /**
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    public function cachedPrice(): array
    {
        try {
            return Cache::remember(self::PRICES_CACHE_KEY, self::PRICES_CACHE_SECONDS, function (): array {
                $prices = $this->price();

                Cache::forever(self::LAST_PRICES_CACHE_KEY, $prices);

                return $prices;
            });
        } catch (RetryableAPIException|NonRetryableApiException $exception) {
            report($exception);

            $prices = Cache::get(self::LAST_PRICES_CACHE_KEY) ?? throw $exception;

            Cache::put(self::PRICES_CACHE_KEY, $prices, self::LAST_PRICES_CACHE_SECONDS);

            return $prices;
        }
    }

    /**
     * @throws NonRetryableApiException
     * @throws RetryableAPIException
     */
    public function price(): array
    {
        try {
            $response = Http::asJson()
                ->connectTimeout(2)
                ->timeout(3)
                ->get($this->url('pricing'));
        } catch (ConnectionException $exception) {
            throw new RetryableAPIException(message: $exception->getMessage(), previous: $exception);
        }

        $this->handleError($response);

        if (blank($response->json('rates')) || blank($response->json('tokens'))) {
            throw new RetryableAPIException(message: 'Pricing is missing in the response');
        }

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
