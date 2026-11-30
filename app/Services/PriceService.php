<?php

namespace App\Services;

use App\DTO\ImageDto;
use App\Enums\TokenType;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class PriceService
{
    public const string MAX = 'max';

    public const string MIN = 'min';

    public function __construct(
        protected array $priceMapping,
        protected ImageDto $imageDto,
    ) {}

    public static function actualPriceNano(array $usage, array $rates): array
    {
        $providerCostNano = static::providerCostNano($usage, $rates);

        return [
            'price_nano' => $providerCostNano,
            'user_price_nano' => static::applyMarkup($providerCostNano),
        ];
    }

    protected static function providerCostNano(array $usage, array $rates): int
    {
        static::warnAboutUnknownTokens($usage);

        $providerCostNano = 0;

        foreach (TokenType::cases() as $tokenType) {
            $key = $tokenType->value;

            $tokenUsage = $usage[$key] ?? 0;

            if (! $tokenUsage) {
                continue;
            }

            if (! isset($rates[$key])) {
                throw new UnexpectedValueException('No rate found for '.$key);
            }

            $providerCostNano += $tokenUsage * static::pricePerTokenInNano($rates[$key]);

        }

        return $providerCostNano;
    }

    protected static function warnAboutUnknownTokens(array $usage): void
    {
        $knownTokens = ['total_tokens', ...TokenType::values(TokenType::cases())];

        $nonZeroUsage = array_filter($usage, fn ($tokenUsage) => $tokenUsage > 0);

        $unknownTokens = array_diff(array_keys($nonZeroUsage), $knownTokens);

        if ($unknownTokens) {
            Log::warning('Unknown token types are not charged', [
                'unknown' => $unknownTokens,
                'usage' => $nonZeroUsage,
            ]);
        }
    }

    public function estimatePricesNano(): array
    {
        $minPriceInNano = $this->inputTextPrice(self::MIN)
            + $this->inputImagePrice()
            + $this->outputPrice()
            + $this->reasoningPrice(self::MIN);

        $maxPriceInNano = $this->inputTextPrice()
            + $this->inputImagePrice()
            + $this->outputPrice()
            + $this->reasoningPrice();

        return [
            self::MIN => static::applyMarkup($minPriceInNano, self::MIN),
            self::MAX => static::applyMarkup($maxPriceInNano),
        ];
    }

    public static function applyMarkup(int $providerCostNano, string $border = self::MAX): int
    {
        $result = $providerCostNano * (100 + (int) config('pixelforge.markup_percentage'));

        return $border === self::MAX
            ? intdiv($result + 99, 100)
            : intdiv($result, 100);
    }

    public function estimatePrices(): array
    {
        return array_map(fn (int $price) => $price / 1000000000, $this->estimatePricesNano());
    }

    public function inputTextTokens(string $border = self::MAX): int
    {
        $tokenPrices = $this->priceMapping['tokens'];

        $textTokenVariance = (int) round($tokenPrices['text_token_variance'] * 100);

        $tokens = (int) ceil(mb_strlen($this->imageDto->prompt) / $tokenPrices['characters_per_text_token']);

        return $border === self::MAX ?
            (int) ceil($tokens * (100 + $textTokenVariance) / 100)
            :
            (int) floor($tokens * (100 - $textTokenVariance) / 100);
    }

    public function inputTextPrice(string $border = self::MAX): int
    {
        return $this->inputTextTokens($border) * static::pricePerTokenInNano($this->priceMapping['rates']['input_text_tokens']);
    }

    public function inputImageTokens(): int
    {
        $perReferenceImage = $this->priceMapping['tokens']['per_reference_image'];

        return count($this->imageDto->referenceImages) * $perReferenceImage;
    }

    public function inputImagePrice(): int
    {
        return $this->inputImageTokens() * static::pricePerTokenInNano($this->priceMapping['rates']['input_image_tokens']);
    }

    public function outputTokens(): int
    {
        return $this->priceMapping['tokens']['output'][$this->imageDto->quality][$this->imageDto->size];
    }

    public function outputPrice(): int
    {
        return $this->outputTokens() * static::pricePerTokenInNano($this->priceMapping['rates']['output_tokens']);
    }

    public function reasoningTokens(string $border = self::MAX): int
    {
        return $this->priceMapping['tokens']['reasoning'][$this->imageDto->quality][$border];
    }

    public function reasoningPrice(string $border = self::MAX): int
    {
        return $this->reasoningTokens($border) * static::pricePerTokenInNano($this->priceMapping['rates']['reasoning_tokens']);
    }

    public static function pricePerTokenInNano(string $priceInDollars): int
    {
        return (int) bcmul($priceInDollars, '1000', 0);
    }
}
