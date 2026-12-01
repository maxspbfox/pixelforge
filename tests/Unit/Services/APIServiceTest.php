<?php

use App\DTO\ImageDto;
use App\DTO\PaginationDto;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use App\Services\APIService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config([
        'pixelforge.api_key' => 'pf_test',
        'pixelforge.url' => 'https://pixelforge.test/v1',
    ]);

    Http::preventStrayRequests();
});

function findGenerationError(): Throwable
{
    try {
        app(APIService::class)->find('gen_1');
    } catch (Throwable $exception) {
        return $exception;
    }

    throw new RuntimeException('Finding the generation did not fail');
}

test('a generation is found by its Pixelforge id', function () {
    $generation = ['id' => 'gen_1', 'status' => 'processing'];

    Http::fake(['pixelforge.test/v1/generations/gen_1' => Http::response($generation)]);

    expect(app(APIService::class)->find('gen_1'))->toBe($generation);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->hasHeader('Authorization', 'Bearer pf_test'));
});

test('a connection failure can be retried and keeps its cause', function () {
    Http::fake(['pixelforge.test/*' => Http::failedConnection('Connection timed out')]);

    $exception = findGenerationError();

    expect($exception)->toBeInstanceOf(RetryableAPIException::class)
        ->and($exception->getMessage())->toBe('Connection timed out')
        ->and($exception->getPrevious())->toBeInstanceOf(ConnectionException::class);
});

test('a rate limit can be retried after the requested delay', function () {
    Http::fake(['pixelforge.test/*' => Http::response(
        ['error' => ['code' => 'rate_limit_exceeded', 'message' => 'Slow down']],
        429,
        ['Retry-After' => '17'],
    )]);

    $exception = findGenerationError();

    expect($exception)->toBeInstanceOf(RetryableAPIException::class)
        ->and($exception->getRetryAfter())->toBe(17)
        ->and($exception->getApiCode())->toBe('rate_limit_exceeded');
});

test('a server failure can be retried', function () {
    Http::fake(['pixelforge.test/*' => Http::response('Bad gateway', 502)]);

    expect(findGenerationError())->toBeInstanceOf(RetryableAPIException::class);
});

test('a permanent refusal cannot be retried', function (int $status, string $code) {
    Http::fake(['pixelforge.test/*' => Http::response(
        ['error' => ['code' => $code, 'message' => 'Refused']],
        $status,
    )]);

    $exception = findGenerationError();

    expect($exception)->toBeInstanceOf(NonRetryableApiException::class)
        ->and($exception->getApiCode())->toBe($code);
})->with([
    'unknown generation' => [404, 'not_found'],
    'invalid API key' => [401, 'invalid_api_key'],
]);

test('a success response without a generation id can be retried', function (string $body) {
    Http::fake(['pixelforge.test/*' => Http::response($body)]);

    expect(findGenerationError())->toBeInstanceOf(RetryableAPIException::class);
})->with([
    'empty body' => [''],
    'not JSON' => ['<html></html>'],
    'no id' => ['{"status":"queued"}'],
]);

test('a lookup gives up sooner than a submit', function () {
    $timeouts = [];

    Http::fake(function (Request $request, array $options) use (&$timeouts) {
        $timeouts[$request->method()] = [$options['connect_timeout'], $options['timeout']];

        return Http::response(['id' => 'gen_1', 'status' => 'queued']);
    });

    app(APIService::class)->find('gen_1');
    app(APIService::class)->image(new ImageDto('A cat'), 'key');

    expect($timeouts)->toBe(['GET' => [5, 10], 'POST' => [5, 30]]);
});

test('the pricing is returned', function () {
    $pricing = ['rates' => ['output_tokens' => '40.00'], 'tokens' => ['per_reference_image' => 765]];
    Http::fake(['pixelforge.test/v1/pricing' => Http::response($pricing)]);

    expect(app(APIService::class)->price())->toBe($pricing);
});

test('a pricing response without rates or tokens can be retried', function (string $body) {
    Http::fake(['pixelforge.test/v1/pricing' => Http::response($body)]);

    expect(fn () => app(APIService::class)->price())->toThrow(RetryableAPIException::class);
})->with([
    'empty body' => [''],
    'not JSON' => ['<html></html>'],
    'empty object' => ['{}'],
    'no rates' => ['{"tokens":{"per_reference_image":765}}'],
    'no tokens' => ['{"rates":{"output_tokens":"40.00"}}'],
]);

test('a generation list is returned', function (array $generations) {
    $list = ['object' => 'list', 'data' => $generations, 'has_more' => false, 'next_cursor' => null];
    Http::fake(['pixelforge.test/v1/generations?*' => Http::response($list)]);

    expect(app(APIService::class)->all(new PaginationDto(limit: 2)))->toBe($list);
})->with([
    'with generations' => [[['id' => 'gen_1', 'status' => 'queued']]],
    'without generations' => [[]],
]);

test('a list response without generations data can be retried', function (string $body) {
    Http::fake(['pixelforge.test/v1/generations?*' => Http::response($body)]);

    expect(fn () => app(APIService::class)->all(new PaginationDto))->toThrow(RetryableAPIException::class);
})->with([
    'empty body' => [''],
    'not JSON' => ['<html></html>'],
    'no data' => ['{"object":"list"}'],
    'data is null' => ['{"data":null}'],
]);

test('connection failures of the pricing and the list can be retried', function (Closure $request) {
    Http::fake(['pixelforge.test/*' => Http::failedConnection()]);

    expect(fn () => $request(app(APIService::class)))->toThrow(RetryableAPIException::class);
})->with([
    'pricing' => [fn (APIService $client) => $client->price()],
    'list' => [fn (APIService $client) => $client->all(new PaginationDto)],
]);

/**
 * @return array<string, mixed>
 */
function pricing(string $outputRate = '40.00'): array
{
    return ['rates' => ['output_tokens' => $outputRate], 'tokens' => ['per_reference_image' => 765]];
}

test('the pricing is requested once in ten minutes', function () {
    Http::fake(['pixelforge.test/v1/pricing' => Http::sequence()->push(pricing('40.00'))->push(pricing('50.00'))]);
    $client = app(APIService::class);

    expect($client->cachedPrice())->toBe(pricing('40.00'))
        ->and($client->cachedPrice())->toBe(pricing('40.00'));
    Http::assertSentCount(1);

    $this->travel(601)->seconds();

    expect($client->cachedPrice())->toBe(pricing('50.00'));
});

test('the last known pricing is used and the failure reported when the pricing is unavailable', function (Closure $failure) {
    Exceptions::fake();
    Http::fake(['pixelforge.test/v1/pricing' => Http::sequence()->push(pricing())->pushResponse($failure())]);
    $client = app(APIService::class);
    $client->cachedPrice();

    $this->travel(30)->days();

    expect($client->cachedPrice())->toBe(pricing());
    Exceptions::assertReportedCount(1);
})->with([
    'overloaded' => [fn () => Http::response(['error' => ['code' => 'overloaded', 'message' => 'Overloaded']], 503)],
    'permanent refusal' => [fn () => Http::response(['error' => ['code' => 'not_found', 'message' => 'Not found']], 404)],
    'invalid body' => [fn () => Http::response('<html></html>')],
]);

test('the last known pricing is reused for a minute before the next request', function () {
    Exceptions::fake();
    Cache::forever(APIService::LAST_PRICES_CACHE_KEY, pricing('40.00'));
    Http::fake(['pixelforge.test/v1/pricing' => Http::sequence()->push('', 503)->push(pricing('50.00'))]);
    $client = app(APIService::class);

    expect($client->cachedPrice())->toBe(pricing('40.00'))
        ->and($client->cachedPrice())->toBe(pricing('40.00'));
    Http::assertSentCount(1);

    $this->travel(61)->seconds();

    expect($client->cachedPrice())->toBe(pricing('50.00'));
});

test('the failure is thrown when no pricing has ever been received', function () {
    Http::fake(['pixelforge.test/v1/pricing' => Http::response('', 503)]);

    expect(fn () => app(APIService::class)->cachedPrice())->toThrow(RetryableAPIException::class);
});
