<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'is_final' => $this->status->isFinal(),
            'size' => $this->size,
            'quality' => $this->quality,
            'prompt' => $this->prompt,
            'reference_images' => $this->reference_images,
            'image_url' => $this->image_url,
            'error' => $this->error,
            'estimated_min_price' => $this->estimated_min_price,
            'estimated_max_price' => $this->estimated_max_price,
            'user_price' => $this->user_price,
            'image_url_expires_at' => $this->image_url_expires_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
