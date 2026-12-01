<?php

use App\Enums\Status;
use App\Models\Image;
use App\Services\ImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    config(['pixelforge.markup_percentage' => 25]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function savedSuccess(array $overrides = []): array
{
    return [
        'id' => 'gen_1',
        'status' => 'succeeded',
        'image_url' => 'https://pixelforge.test/gen_1.png',
        'image_url_expires_at' => '2026-11-28T12:00:20Z',
        'usage' => ['output_tokens' => 1000],
        'rates' => ['output_tokens' => '40.00'],
        'started_at' => '2026-11-27T12:00:05Z',
        'completed_at' => '2026-11-27T12:00:20Z',
        ...$overrides,
    ];
}

test('a generation is saved on the given image only', function () {
    $image = Image::factory()->create(['pixelforge_id' => null]);
    $other = Image::factory()->create(['pixelforge_id' => null]);

    app(ImageService::class)->save($image->id, savedSuccess());

    expect($image->fresh())
        ->status->toBe(Status::SUCCEEDED)
        ->pixelforge_id->toBe('gen_1')
        ->price_nano->toBe(40_000_000)
        ->user_price_nano->toBe(50_000_000);
    expect($other->fresh()->status)->toBe(Status::PENDING);
});

test('a final generation is not charged again', function (Status $status) {
    $image = Image::factory()->create([
        'pixelforge_id' => 'gen_1',
        'status' => $status,
        'price_nano' => 1,
        'user_price_nano' => 2,
    ]);

    app(ImageService::class)->save($image->id, savedSuccess());

    expect($image->fresh())
        ->status->toBe($status)
        ->price_nano->toBe(1)
        ->user_price_nano->toBe(2);
})->with([
    'succeeded' => [Status::SUCCEEDED],
    'failed' => [Status::FAILED],
]);

test('a missing image is logged', function () {
    Log::spy();

    app(ImageService::class)->save(999, savedSuccess());

    Log::shouldHaveReceived('warning')->once()->with('Image not found', [
        'generation_id' => 'gen_1',
        'image_id' => 999,
        'status' => 'succeeded',
    ]);
});

test('an unknown status is logged and changes nothing', function (?string $status) {
    Log::spy();
    $image = Image::factory()->create(['pixelforge_id' => null]);

    app(ImageService::class)->save($image->id, savedSuccess(['status' => $status]));

    expect($image->fresh())
        ->status->toBe(Status::PENDING)
        ->pixelforge_id->toBeNull();
    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message) => $message === 'Unknown status');
})->with(['unknown' => ['paused'], 'missing' => [null]]);

test('an image is left unchanged when its price cannot be calculated', function () {
    $image = Image::factory()->create(['pixelforge_id' => 'gen_1', 'status' => Status::PROCESSING]);

    expect(fn () => app(ImageService::class)->save($image->id, savedSuccess(['rates' => []])))
        ->toThrow(UnexpectedValueException::class);

    expect($image->fresh())
        ->status->toBe(Status::PROCESSING)
        ->image_url->toBeNull()
        ->user_price_nano->toBeNull();
});

test('a generation of another image is logged and changes nothing', function (?string $generationId) {
    Log::spy();
    $image = Image::factory()->create(['pixelforge_id' => 'gen_mine', 'status' => Status::PROCESSING]);

    app(ImageService::class)->save($image->id, savedSuccess(['id' => $generationId]));

    expect($image->fresh())
        ->pixelforge_id->toBe('gen_mine')
        ->status->toBe(Status::PROCESSING)
        ->user_price_nano->toBeNull();
    Log::shouldHaveReceived('warning')->once()
        ->withArgs(fn (string $message) => $message === 'Generation belongs to another image');
})->with(['other id' => ['gen_foreign'], 'no id' => [null]]);
