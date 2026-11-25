<?php

namespace App\Services;

use App\DTO\ImageDto;

class PriceService
{
    public const string MAX = 'max';

    public const string MIN = 'min';

    public function __construct(
        protected array $priceMapping,
        protected ImageDto $imageDto,
    ) {}

    public function estimatePrices(): array
    {
        $minPriceInNanoDollars = $this->inputTextPrice(self::MIN) + $this->inputImagePrice() + $this->outputPrice() + $this->reasoningPrice(self::MIN);
        $maxPriceInNanoDollars = $this->inputTextPrice() + $this->inputImagePrice() + $this->outputPrice() + $this->reasoningPrice();

        return [
            'min_price' => $minPriceInNanoDollars / 1000000000,
            'max_price' => $maxPriceInNanoDollars / 1000000000,
        ];
    }

    public function inputTextTokens(string $border = self::MAX): float|int
    {
        $tokenPrices = $this->priceMapping['tokens'];

        $textTokenVariance = (int) round($tokenPrices['text_token_variance'] * 100);

        $tokens = (int) ceil(mb_strlen($this->imageDto->prompt) / $tokenPrices['characters_per_text_token']);

        return $border === self::MAX ?
            (int) ceil($tokens * (100 + $textTokenVariance) / 100)
            :
            (int) floor($tokens * (100 - $textTokenVariance) / 100);
    }

    public function inputTextPrice(string $border = self::MAX): float|int
    {
        return $this->inputTextTokens($border) * $this->pricePerTokenInNanoDollars($this->priceMapping['rates']['input_text_tokens']);
    }

    public function inputImageTokens(): int
    {
        $perReferenceImage = $this->priceMapping['tokens']['per_reference_image'];

        return count($this->imageDto->referenceImages) * $perReferenceImage;
    }

    public function inputImagePrice(): int
    {
        return $this->inputImageTokens() * $this->pricePerTokenInNanoDollars($this->priceMapping['rates']['input_image_tokens']);
    }

    public function outputTokens(): float
    {
        return $this->priceMapping['tokens']['output'][$this->imageDto->quality][$this->imageDto->size];
    }

    public function outputPrice(): float
    {
        return $this->outputTokens() * $this->pricePerTokenInNanoDollars($this->priceMapping['rates']['output_tokens']);
    }

    public function reasoningTokens($border = self::MAX): float
    {
        return $this->priceMapping['tokens']['reasoning'][$this->imageDto->quality][$border];
    }

    public function reasoningPrice($border = self::MAX): float
    {
        return $this->reasoningTokens($border) * $this->pricePerTokenInNanoDollars($this->priceMapping['rates']['reasoning_tokens']);
    }

    public function pricePerTokenInNanoDollars(float $priceInDollars): float
    {
        return $priceInDollars * 1000;
    }
}
