<?php

namespace App\DTO;

use App\Enums\Quality;
use App\Enums\Size;

final readonly class ImageDto
{
    public function __construct(
        public string $prompt,
        public string $size = Size::SQUARE->value,
        public string $quality = Quality::MEDIUM->value,
        public array $referenceImages = [],
        public array $metadata = [],
    ) {}

    public function data(): array
    {
        return [
            'prompt' => $this->prompt,
            'size' => $this->size,
            'quality' => $this->quality,
            'reference_images' => $this->referenceImages,
            'metadata' => (object) $this->metadata,
        ];
    }
}
