<?php

namespace Database\Factories;

use App\Enums\Quality;
use App\Enums\Size;
use App\Enums\Status;
use App\Models\Image;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Image>
 */
class ImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => fake()->unique()->uuid(),
            'user_id' => User::factory(),
            'pixelforge_id' => fake()->unique()->uuid(),
            'status' => Status::PENDING->value,
            'size' => Size::SQUARE->value,
            'quality' => Quality::MEDIUM->value,
            'prompt' => fake()->sentence(),
            'reference_images' => null,
            'image_url' => null,
            'usage' => null,
            'rates' => null,
            'error' => null,
            'error_message' => null,
            'error_code' => null,
            'estimated_min_price_nano' => null,
            'estimated_max_price_nano' => null,
            'price_nano' => null,
            'user_price_nano' => null,
        ];
    }
}
