<?php

namespace App\Jobs;

use App\DTO\ImageDto;
use App\Enums\ErrorCode;
use App\Enums\Status;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use App\Models\Image;
use App\Services\APIService;
use App\Services\ImageService;
use DateTime;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GenerateImage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int MAX_RELEASE_DELAY = 60;

    public const int INTERVAL_BETWEEN_TRIES = 5;

    public const int MAX_OUTAGES = 6;

    public function __construct(
        protected int $imageId
    ) {}

    public function retryUntil(): DateTime
    {
        return now()->plus(minutes: config('pixelforge.submit_retry_minutes'));
    }

    /**
     * @return int[]
     */
    public function backoff(): array
    {
        return [5, 15, 30, 60];
    }

    public function handle(APIService $client, ImageService $imageService): void
    {
        $image = Image::find($this->imageId);

        if (! $image || $image->isSubmitted()) {
            return;
        }

        $imageDto = ImageDto::fromModel($image);

        try {
            $response = $client->image($imageDto, $image->uuid);
        } catch (RetryableAPIException $exception) {
            if ($this->shouldGiveUp($exception)) {
                $this->markAsFailed(
                    'Pixelforge is temporarily unavailable. You were not charged, please try again.',
                    ErrorCode::SUBMIT_FAILED->value,
                );

                return;
            }

            $this->release($this->releaseDelay($exception));

            return;
        } catch (NonRetryableApiException $exception) {
            $this->markAsFailed($exception->getMessage(), $exception->getApiCode() ?? ErrorCode::UNKNOWN_CODE->value);

            return;
        }

        $this->storePixelforgeId($response['id']);

        $imageService->save($image->id, $response);
    }

    /**
     * Outages are counted separately from attempts, because an image may wait for a free slot many times.
     */
    protected function shouldGiveUp(RetryableAPIException $exception): bool
    {
        if (in_array($exception->getApiCode(), ErrorCode::values(ErrorCode::waitableCodes()), true)) {
            return false;
        }

        $key = "generate-image:{$this->imageId}:outages";

        Cache::add($key, 0, $this->uniqueFor());

        return Cache::increment($key) >= self::MAX_OUTAGES;
    }

    protected function releaseDelay(RetryableAPIException $exception): int
    {
        $delay = max(
            $exception->getRetryAfter() ?? 0,
            $this->attempts() * self::INTERVAL_BETWEEN_TRIES,
        );

        return min(self::MAX_RELEASE_DELAY, $delay);
    }

    protected function storePixelforgeId(string $pixelforgeId): void
    {
        Image::query()
            ->where('id', $this->imageId)
            ->whereNull('pixelforge_id')
            ->update(['pixelforge_id' => $pixelforgeId]);
    }

    protected function markAsFailed(string $message, string $code): void
    {
        Image::query()
            ->where('id', $this->imageId)
            ->where('status', Status::PENDING->value)
            ->whereNull('pixelforge_id')
            ->update([
                'status' => Status::FAILED->value,
                'error' => [
                    'message' => $message,
                    'code' => $code,
                ],
                'price_nano' => 0,
                'user_price_nano' => 0,
            ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->markAsFailed('Service is not available', ErrorCode::SUBMIT_FAILED->value);
    }

    public function uniqueId(): int
    {
        return $this->imageId;
    }

    public function uniqueFor(): int
    {
        return Image::lostAfterMinutes() * 60;
    }
}
