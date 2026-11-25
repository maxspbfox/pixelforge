<?php

namespace App\Services;

use App\DTO\ImageDto;

class ImageService
{
    public function __construct(
        public APIService $client,
    ) {}

    public function generate(ImageDto $imageDto)
    {
        return $this->client->image($imageDto);
    }
}
