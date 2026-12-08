<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\ProductFields;
use SensitiveParameter;

/**
 * A product as seen in search results, category listings and batch lookups. Prices are integer cents.
 *
 * @phpstan-import-type CommonFields from ProductFields
 */
final readonly class ProductSummary implements JsonSerializable
{
    /**
     * @param  list<ProductPromotion>  $promotions
     */
    public function __construct(
        public string $sku,
        public string $title,
        public ?string $subtitle,
        public ?string $brand,
        public ?string $url,
        public ?string $imageUrl,
        public ?int $priceCents,
        public ?int $promoPriceCents,
        public ?UnitPrice $unitPrice,
        public ?bool $available,
        public ?string $availabilityReason,
        public array $promotions,
        public ?string $weightMeasure,
        public int|float|null $netContent,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(...ProductFields::common($data));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'sku' => $this->sku,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'brand' => $this->brand,
            'url' => $this->url,
            'imageUrl' => $this->imageUrl,
            'priceCents' => $this->priceCents,
            'promoPriceCents' => $this->promoPriceCents,
            'unitPrice' => $this->unitPrice,
            'available' => $this->available,
            'availabilityReason' => $this->availabilityReason,
            'promotions' => $this->promotions,
            'weightMeasure' => $this->weightMeasure,
            'netContent' => $this->netContent,
        ];
    }
}
