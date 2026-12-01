<?php

namespace App\Http\Controllers;

use App\DTO\ImageDto;
use App\Enums\Quality;
use App\Enums\Size;
use App\Enums\Status;
use App\Http\Requests\IndexImagesRequest;
use App\Http\Requests\ShowEstimatePricesRequest;
use App\Http\Requests\StoreImageRequest;
use App\Http\Resources\ImageResource;
use App\Jobs\GenerateImage;
use App\Models\Image;
use App\Services\APIService;
use App\Services\PriceService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ImageController extends Controller
{
    public function index(IndexImagesRequest $request)
    {
        $filters = $request->filters();

        return Inertia::render('Images/Index', [
            'images' => fn () => ImageResource::collection($this->images($filters)),
            'filters' => $filters,
            'statuses' => Status::cases(),
            'qualities' => Quality::cases(),
            'sizes' => Size::cases(),
        ]);
    }

    /**
     * @param  array{status: ?string, quality: ?string, size: ?string}  $filters
     */
    protected function images(array $filters): LengthAwarePaginator
    {
        return Image::where('user_id', Auth::id())
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['quality'], fn (Builder $query, string $quality) => $query->where('quality', $quality))
            ->when($filters['size'], fn (Builder $query, string $size) => $query->where('size', $size))
            ->latest()
            ->paginate()
            ->withQueryString();
    }

    public function create(APIService $apiService, ShowEstimatePricesRequest $request)
    {
        $imageDto = new ImageDto(
            $request->prompt ?? '',
            $request->size ?? Size::SQUARE->value,
            $request->quality ?? Quality::MEDIUM->value,
            $request->reference_images ?? [],
        );

        $prices = $apiService->cachedPrice();

        $estimatePrices = (new PriceService($prices, $imageDto))->estimatePrices();

        return Inertia::render('Images/Create', [
            'sizes' => Size::cases(),
            'qualities' => Quality::cases(),
            'estimatePrices' => fn () => $estimatePrices,
        ]);
    }

    public function store(StoreImageRequest $request, APIService $apiService)
    {
        $imageDto = new ImageDto(
            $request->prompt,
            $request->size,
            $request->quality,
            $request->reference_images ?? [],
        );

        $prices = $apiService->cachedPrice();

        $estimatePricesNano = (new PriceService($prices, $imageDto))->estimatePricesNano();

        $image = Auth::user()
            ->images()
            ->create([
                ...$request->validated(),
                'uuid' => Str::uuid()->toString(),
                'estimated_min_price_nano' => $estimatePricesNano[PriceService::MIN],
                'estimated_max_price_nano' => $estimatePricesNano[PriceService::MAX],
            ]);

        GenerateImage::dispatch($image->id);

        return to_route('images.index');
    }
}
