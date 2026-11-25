<?php

namespace App\Services;

use App\DTO\ImageDto;
use App\DTO\PaginationDto;
use App\Enums\ErrorCode;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class APIService
{
    /**
     * @return array|mixed
     *
     * @throws ConnectionException
     */
    public function image(ImageDto $imageDto): mixed
    {
        $idempotencyKey = Str::uuid()->toString();

        $response = Http::withToken(config('pixelforge.api_key'))
            ->asJson()
            ->withHeaders([
                'Idempotency-Key' => $idempotencyKey,
            ])
            ->post($this->url('generations'), [...$imageDto->data()])
            ->json();

        $this->handleError($response);

        return $response;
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
            ->get($this->url("generations/{$id}"))
            ->json();

        $this->handleError($response);

        return $response;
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
            ->get($this->url("generations?{$queryString}"))
            ->json();

        $this->handleError($response);

        return $response;
    }

    public function price()
    {
        $response = Http::asJson()
            ->get($this->url('pricing'))
            ->json();

        $this->handleError($response);

        return $response;
    }

    /**
     * @throws Exception
     */
    protected function handleError($response): void
    {
        if ($response['error'] ?? false) {
            $message = $response['error']['message'];
            $code = $response['error']['code'];

            if (in_array($code, $this->enumValues(ErrorCode::retryableCodes()), true)) {
                throw new RetryableAPIException($message);
            }

            if (in_array($code, $this->enumValues(ErrorCode::nonRetryableCodes()), true)) {
                throw new NonRetryableApiException($message);
            }

            throw new Exception($message);
        }
    }

    protected function enumValues(array $arr): array
    {
        return Arr::pluck($arr, 'value');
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
