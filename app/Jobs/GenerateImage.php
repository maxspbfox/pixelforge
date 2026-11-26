<?php

namespace App\Jobs;

use App\DTO\ImageDto;
use App\Enums\Status;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use App\Models\Image;
use App\Services\APIService;
use DateTime;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateImage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $imageId
    ) {}

    public function retryUntil(): DateTime
    {
        return now()->plus(minutes: 10);
    }

    public function handle(APIService $client): void
    {
        $image = Image::find($this->imageId);

        if ($image->isGenerated()) {
            return;
        }

        try {
            $imageDto = ImageDto::fromModel($image);
            $response = $client->image($imageDto, $image->uuid);
        } catch (RetryableAPIException $exception) {
            $retryAfter = $exception->getRetryAfter() ?? min(60, $this->attempts() * 5);
            $this->release($retryAfter);

            return;
        } catch (NonRetryableApiException $exception) {
            $this->markAsFailed($exception->getMessage(), $exception->getApiCode());

            return;
        }

        $image->update([
            'pixelforge_id' => $response['id'],
            'status' => $response['status'],
        ]);
    }

    protected function markAsFailed(string $message, string $code): void
    {
        Image::where('status', Status::PENDING->value)
            ->where('id', $this->imageId)
            ->update([
                'status' => Status::FAILED->value,
                'error_message' => $message,
                'error_code' => $code,
                'price_nano' => 0,
                'user_price_nano' => 0,
            ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->markAsFailed('Service is not available', 'submit_failed');
    }
}
