<?php

namespace App\Models;

use App\Enums\ErrorCode;
use App\Enums\Quality;
use App\Enums\Size;
use App\Enums\Status;
use Database\Factories\ImageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Image extends Model
{
    /** @use HasFactory<ImageFactory> */
    use HasFactory;

    public const int NANO_PER_DOLLAR = 1_000_000_000;

    public const int PRICE_DECIMALS = 9;

    public const int STUCK_AFTER_MINUTES = 2;

    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'size' => Size::class,
            'quality' => Quality::class,
            'reference_images' => 'array',
            'usage' => 'array',
            'rates' => 'array',
            'error' => 'array',
            'image_url_expires_at' => 'datetime',
            'created_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected $attributes = [
        'status' => Status::PENDING->value,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSubmitted(): bool
    {
        return $this->status->value !== Status::PENDING->value || $this->pixelforge_id !== null;
    }

    public function isSubmitFailed(): bool
    {
        return $this->status->value === Status::FAILED->value
            && ($this->error['code'] ?? null) === ErrorCode::SUBMIT_FAILED->value;
    }

    public function canTransitionTo(Status $nextStatus): bool
    {
        $currentStatus = $this->isSubmitFailed() ? Status::PENDING : $this->status;

        return $currentStatus->canTransitionTo($nextStatus);
    }

    public static function stuck(): Builder
    {
        return self::query()
            ->whereNotNull('pixelforge_id')
            ->whereNotIn('status', Status::finalStatuses())
            ->where('updated_at', '<', now()->subMinutes(self::STUCK_AFTER_MINUTES))
            ->orderBy('updated_at');
    }

    public static function lostAfterMinutes(): int
    {
        return config('pixelforge.submit_retry_minutes') + config('pixelforge.lost_margin_minutes');
    }

    public static function lost(): Builder
    {
        return self::query()
            ->whereNull('pixelforge_id')
            ->where('status', Status::PENDING->value)
            ->where('updated_at', '<', now()->subMinutes(self::lostAfterMinutes()))
            ->orderBy('updated_at');
    }

    protected function estimatedMinPrice(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->formatPrice($this->estimated_min_price_nano),
        );
    }

    protected function estimatedMaxPrice(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->formatPrice($this->estimated_max_price_nano),
        );
    }

    protected function userPrice(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->formatPrice($this->user_price_nano),
        );
    }

    protected function formatPrice(?int $priceNano): ?string
    {
        if ($priceNano === null) {
            return null;
        }

        return '$'.bcdiv((string) $priceNano, (string) self::NANO_PER_DOLLAR, self::PRICE_DECIMALS);
    }
}
