<?php

use App\DTO\ImageDto;
use App\Services\PriceService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['pixelforge.markup_percentage' => 25]);
});

/**
 * @param  array<string, int>  $overrides
 * @return array<string, int>
 */
function tokenUsage(array $overrides = []): array
{
    return [
        'input_text_tokens' => 100,
        'input_image_tokens' => 200,
        'output_tokens' => 1100,
        'reasoning_tokens' => 1000,
        'total_tokens' => 2400,
        ...$overrides,
    ];
}

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function tokenRates(array $overrides = []): array
{
    return [
        'input_text_tokens' => '5.00',
        'input_image_tokens' => '10.00',
        'output_tokens' => '40.00',
        'reasoning_tokens' => '12.50',
        ...$overrides,
    ];
}

function estimateFor(ImageDto $imageDto): PriceService
{
    return new PriceService([
        'rates' => tokenRates(),
        'tokens' => [
            'characters_per_text_token' => 4,
            'text_token_variance' => 0.15,
            'per_reference_image' => 765,
            'output' => ['high' => ['1536x1024' => 6450]],
            'reasoning' => ['high' => ['min' => 2000, 'max' => 8000]],
        ],
    ], $imageDto);
}

test('the actual cost is the sum of every token type at its own rate', function () {
    Log::spy();

    // 100 × 5000 + 200 × 10000 + 1100 × 40000 + 1000 × 12500 nano-dollars
    expect(PriceService::actualPriceNano(tokenUsage(), tokenRates()))->toBe([
        'price_nano' => 59_000_000,
        'user_price_nano' => 73_750_000,
    ]);

    Log::shouldNotHaveReceived('warning');
});

test('a token type missing from usage costs nothing', function () {
    $usage = tokenUsage();
    unset($usage['input_image_tokens']);

    expect(PriceService::actualPriceNano($usage, tokenRates())['price_nano'])->toBe(57_000_000);
});

test('a rate for an unknown token type without tokens is ignored', function () {
    $rates = tokenRates(['audio_tokens' => '99.00']);

    expect(PriceService::actualPriceNano(tokenUsage(), $rates)['price_nano'])->toBe(59_000_000);
});

test('tokens of an unknown type are logged because they are not charged', function () {
    Log::spy();

    $price = PriceService::actualPriceNano(tokenUsage(['audio_tokens' => 5]), tokenRates());

    expect($price['price_nano'])->toBe(59_000_000);

    Log::shouldHaveReceived('warning')->once();
});

test('an unknown token type without tokens is not logged', function () {
    Log::spy();

    PriceService::actualPriceNano(tokenUsage(['audio_tokens' => 0]), tokenRates());

    Log::shouldNotHaveReceived('warning');
});

test('a missing rate is refused when its tokens were used', function () {
    $rates = tokenRates();
    unset($rates['input_image_tokens']);

    expect(fn () => PriceService::actualPriceNano(tokenUsage(), $rates))
        ->toThrow(UnexpectedValueException::class, 'input_image_tokens');
});

test('a missing rate is ignored when its tokens were not used', function () {
    $rates = tokenRates();
    unset($rates['input_image_tokens']);

    $price = PriceService::actualPriceNano(tokenUsage(['input_image_tokens' => 0]), $rates);

    expect($price['price_nano'])->toBe(57_000_000);
});

test('a token type with a zero rate is free', function () {
    $price = PriceService::actualPriceNano(tokenUsage(), tokenRates(['reasoning_tokens' => '0']));

    expect($price['price_nano'])->toBe(46_500_000);
});

test('markup rounds a fraction of a nano-dollar in the direction of the bound', function (string $bound, int $expected) {
    expect(PriceService::applyMarkup(1, $bound))->toBe($expected);
})->with([
    'max rounds up' => [PriceService::MAX, 2],
    'min rounds down' => [PriceService::MIN, 1],
]);

test('the estimate covers the documented example with markup', function () {
    $imageDto = new ImageDto(str_repeat('a', 400), '1536x1024', 'high', [
        'https://example.com/1.png',
        'https://example.com/2.png',
    ]);

    // Provider cost without markup: 298 725 000 (min) and 373 875 000 (max) nano-dollars
    expect(estimateFor($imageDto)->estimatePricesNano())->toBe([
        'min' => 373_406_250,
        'max' => 467_343_750,
    ]);
});

test('prompt tokens are estimated from characters with a variance', function (string $prompt, int $min, int $max) {
    $estimate = estimateFor(new ImageDto($prompt));

    expect($estimate->inputTextTokens(PriceService::MIN))->toBe($min)
        ->and($estimate->inputTextTokens(PriceService::MAX))->toBe($max);
})->with([
    'empty prompt' => ['', 0, 0],
    'exact tokens' => [str_repeat('a', 400), 85, 115],
    'partial token' => [str_repeat('a', 401), 85, 117],
    'multibyte characters' => [str_repeat('я', 400), 85, 115],
]);
