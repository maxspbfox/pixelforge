<?php

namespace App\Services;

use App\Enums\Status;
use App\Models\Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImageService
{
    public function save(int $imageId, array $generation): void
    {
        DB::transaction(function () use ($imageId, $generation) {
            $generationId = $generation['id'] ?? null;
            $status = $generation['status'] ?? null;

            $context = [
                'generation_id' => $generationId,
                'image_id' => $imageId,
                'status' => $status,
            ];

            $image = Image::query()
                ->where('id', $imageId)
                ->lockForUpdate()
                ->first();

            if (! $image) {
                Log::warning('Image not found', $context);

                return;
            }

            if ($image->pixelforge_id !== null && $image->pixelforge_id !== $generationId) {
                Log::warning('Generation belongs to another image', $context);

                return;
            }

            $nextStatus = Status::tryFrom($status ?? '');

            if (! $nextStatus) {
                Log::warning('Unknown status', $context);

                return;
            }

            if (! $image->canTransitionTo($nextStatus)) {
                Log::debug('Cannot transition image to next status', $context);

                return;
            }

            $image->update(ImageAttributesMapper::attributes($generation));
        });
    }
}
