<?php

use App\Services\WebhookService;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['pixelforge.webhook_secret' => 'whsec_unit']);
});

function signature(string $payload, int $timestamp, string $secret = 'whsec_unit'): string
{
    return hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
}

test('a signature made with our secret is valid', function (int $secondsAgo) {
    $timestamp = time() - $secondsAgo;

    expect(app(WebhookService::class)->hasValidSignature('{"a":1}', "t={$timestamp},v1=".signature('{"a":1}', $timestamp)))
        ->toBeTrue();
})->with(['now' => [0], 'almost five minutes ago' => [290], 'slightly ahead of our clock' => [-290]]);

test('a signature outside of five minutes is invalid', function (int $secondsAgo) {
    $timestamp = time() - $secondsAgo;

    expect(app(WebhookService::class)->hasValidSignature('{}', "t={$timestamp},v1=".signature('{}', $timestamp)))
        ->toBeFalse();
})->with(['too old' => [310], 'too far in the future' => [-310]]);

test('a changed payload is invalid', function () {
    $timestamp = time();

    expect(app(WebhookService::class)->hasValidSignature('{"a":2}', "t={$timestamp},v1=".signature('{"a":1}', $timestamp)))
        ->toBeFalse();
});

test('a changed timestamp is invalid', function () {
    $timestamp = time();

    expect(app(WebhookService::class)->hasValidSignature('{}', 't='.($timestamp - 1).',v1='.signature('{}', $timestamp)))
        ->toBeFalse();
});

test('a signature made with another secret is invalid', function () {
    $timestamp = time();

    expect(app(WebhookService::class)->hasValidSignature('{}', "t={$timestamp},v1=".signature('{}', $timestamp, 'whsec_other')))
        ->toBeFalse();
});

test('a malformed header is invalid', function (?string $header) {
    expect(app(WebhookService::class)->hasValidSignature('{}', $header))->toBeFalse();
})->with([
    'missing' => [null],
    'empty' => [''],
    'not key value pairs' => ['garbage'],
    'no signature' => [fn () => 't='.time()],
    'no timestamp' => [fn () => 'v1='.signature('{}', time())],
]);

test('the secret is configured only when it is not blank', function (?string $secret, bool $isConfigured) {
    config(['pixelforge.webhook_secret' => $secret]);

    expect(app(WebhookService::class)->isSecretConfigured())->toBe($isConfigured);
})->with([
    'secret' => ['whsec_unit', true],
    'empty' => ['', false],
    'spaces' => ['  ', false],
    'missing' => [null, false],
]);

test('only generation events are processed', function (mixed $event, bool $isProcessable) {
    expect(app(WebhookService::class)->hasProcessableEvent($event))->toBe($isProcessable);
})->with([
    'processing' => [['type' => 'generation.processing'], true],
    'succeeded' => [['type' => 'generation.succeeded'], true],
    'failed' => [['type' => 'generation.failed'], true],
    'ping' => [['type' => 'ping'], false],
    'unknown type' => [['type' => 'generation.deleted'], false],
    'no type' => [[], false],
    'invalid JSON' => [null, false],
    'JSON string' => ['generation.succeeded', false],
]);
