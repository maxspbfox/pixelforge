<?php

use App\Enums\Status;
use App\Models\Image;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->freezeSecond();
});

test('a submitted generation without a final status is stuck', function (Status $status) {
    $image = Image::factory()->create(['status' => $status, 'updated_at' => now()->subMinutes(5)]);

    expect(Image::stuck()->pluck('id')->all())->toBe([$image->id]);
})->with([
    'pending' => [Status::PENDING],
    'queued' => [Status::QUEUED],
    'processing' => [Status::PROCESSING],
]);

test('a finished generation is not stuck', function (Status $status) {
    Image::factory()->create(['status' => $status, 'updated_at' => now()->subMinutes(5)]);

    expect(Image::stuck()->count())->toBe(0);
})->with([
    'succeeded' => [Status::SUCCEEDED],
    'failed' => [Status::FAILED],
]);

test('a generation without a Pixelforge id is not stuck', function () {
    Image::factory()->create(['pixelforge_id' => null, 'updated_at' => now()->subMinutes(5)]);

    expect(Image::stuck()->count())->toBe(0);
});

test('a generation is stuck only after two minutes without updates', function (int $seconds, int $expectedCount) {
    Image::factory()->create(['status' => Status::QUEUED, 'updated_at' => now()->subSeconds($seconds)]);

    expect(Image::stuck()->count())->toBe($expectedCount);
})->with([
    'just updated' => [0, 0],
    'exactly two minutes' => [120, 0],
    'over two minutes' => [121, 1],
]);

test('the generations unchecked for the longest time come first', function () {
    $recent = Image::factory()->create(['updated_at' => now()->subMinutes(3)]);
    $oldest = Image::factory()->create(['updated_at' => now()->subMinutes(30)]);
    $middle = Image::factory()->create(['updated_at' => now()->subMinutes(10)]);

    expect(Image::stuck()->pluck('id')->all())->toBe([$oldest->id, $middle->id, $recent->id]);
});

test('a generation that never reached Pixelforge is lost after the retries of its job are over', function (int $seconds, int $expectedCount) {
    config(['pixelforge.submit_retry_minutes' => 30, 'pixelforge.lost_margin_minutes' => 5]);
    Image::factory()->create(['pixelforge_id' => null, 'updated_at' => now()->subSeconds($seconds)]);

    expect(Image::lost()->count())->toBe($expectedCount);
})->with([
    'exactly thirty five minutes' => [2100, 0],
    'over thirty five minutes' => [2101, 1],
]);

test('a submitted or finished generation is not lost', function (array $attributes) {
    Image::factory()->create([...$attributes, 'updated_at' => now()->subHour()]);

    expect(Image::lost()->count())->toBe(0);
})->with([
    'pending with a Pixelforge id' => [['pixelforge_id' => 'gen_1']],
    'submit failure' => [['pixelforge_id' => null, 'status' => Status::FAILED, 'error' => ['code' => 'submit_failed', 'message' => 'Failed']]],
]);
