<?php

namespace App\Services;

use App\Enums\ErrorCode;
use App\Exceptions\NonRetryableApiException;
use App\Exceptions\RetryableAPIException;
use App\Jobs\GenerateImage;
use App\Models\Image;
use Illuminate\Support\Facades\Log;
use Throwable;

class PollingService
{
    public const int BATCH_SIZE = 20;

    public function __construct(
        protected APIService $client,
        protected ImageService $imageService,
    ) {}

    public function poll(int $limit = self::BATCH_SIZE): void
    {
        $images = Image::stuck()->limit($limit)->get();

        foreach ($images as $image) {
            $context = [
                'image_id' => $image->id,
                'generation_id' => $image->pixelforge_id,
            ];

            try {
                $this->refresh($image);
            } catch (RetryableAPIException $exception) {
                Log::warning($exception->getMessage(), [...$context, 'code' => $exception->getApiCode()]);

                break;
            } catch (NonRetryableApiException $exception) {
                Log::error($exception->getMessage(), [...$context, 'code' => $exception->getApiCode()]);

                if ($exception->getApiCode() === ErrorCode::INVALID_API_KEY->value) {
                    break;
                }
            } catch (Throwable $exception) {
                Log::error('Cannot refresh the generation', $context);

                report($exception);
            }
        }
    }

    public function resubmitLost(int $limit = self::BATCH_SIZE): void
    {
        $images = Image::lost()->limit($limit)->get();

        foreach ($images as $image) {
            $image->touch();
            GenerateImage::dispatch($image->id);
        }
    }

    protected function refresh(Image $image): void
    {
        $image->touch();

        $generation = $this->client->find($image->pixelforge_id);

        $this->imageService->save($image->id, $generation);
    }
}
