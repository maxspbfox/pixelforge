<?php

namespace App\Http\Controllers;

use App\DTO\ImageDto;
use App\Enums\Quality;
use App\Enums\Size;
use App\Http\Requests\StoreImageRequest;
use App\Models\Image;
use App\Services\ImageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ImageController extends Controller
{
    public function create()
    {
        return Inertia::render('Images/Create', [
            'sizes' => Size::cases(),
            'qualities' => Quality::cases(),
        ]);
    }

    public function store(StoreImageRequest $request, ImageService $imageService)
    {
        $validated = $request->validated();

        $imageModel = Auth::user()
            ->images()
            ->create([
                ...$validated,
                'uuid' => Str::uuid()->toString()
            ]);


        $imageDto = new ImageDto($request->prompt, $request->size, $request->quality, $request->reference_images, ['image_id' => $imageModel->uuid]);

        $response = $imageService->generate($imageDto);

        $imageModel->update([
            'pixelforge_id' => $response['id'],
            'status' => $response['status'],
            'image_url' => $response['image_url'],
            'usage' => $response['usage'],
            'rates' => $response['rates'],
            'error' => $response['error'],
            'image_url_expires_at' => $response['image_url_expires_at'],
            'started_at' => $response['started_at'],
            'completed_at' => $response['completed_at'],
        ]);
    }
}
