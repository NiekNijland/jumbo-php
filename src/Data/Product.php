<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\ProductFields;
use SensitiveParameter;

/**
 * Product detail: the summary fields plus EAN, categories, ingredients, allergens, nutrition table, images and more.
 * Prices are integer cents. The nutrition table is Jumbo's untyped string table (no parsed view in 0.1).
 *
 * @phpstan-import-type CommonFields from ProductFields
 */
final readonly class Product implements JsonSerializable
{
    /**
     * @param  list<ProductPromotion>  $promotions
     * @param  list<ProductCategory>  $categories
     * @param  list<string>  $ingredients
     * @param  list<ProductImage>  $images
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
        public ?string $ean,
        public array $categories,
        public ?string $rootCategory,
        public array $ingredients,
        public Allergens $allergens,
        public ?string $storage,
        public ?NutritionTable $nutrition,
        public ?string $nutriScore,
        public array $images,
        public ?Manufacturer $manufacturer,
        public ?QuantityLimits $quantity,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $images = [];
        foreach (Json::optionalObjects($data['images'] ?? null) as $image) {
            $mapped = ProductImage::fromArray($image);

            if ($mapped instanceof ProductImage) {
                $images[] = $mapped;
            }
        }

        $nutriScore = Json::section($data['nutriScore'] ?? null)['value'] ?? null;

        return new self(
            ...ProductFields::common($data),
            ean: Json::optionalString($data['ean'] ?? null),
            categories: array_map(ProductCategory::fromArray(...), Json::optionalObjects($data['categories'] ?? null)),
            rootCategory: Json::optionalString($data['rootCategory'] ?? null),
            ingredients: Json::optionalStrings($data['ingredients'] ?? null),
            allergens: Allergens::fromArray($data['productAllergens'] ?? null),
            storage: Json::optionalString($data['storage'] ?? null),
            nutrition: NutritionTable::fromArray($data['nutritionsTable'] ?? null),
            nutriScore: is_string($nutriScore) ? $nutriScore : null,
            images: $images,
            manufacturer: Manufacturer::fromArray($data['manufacturer'] ?? null),
            quantity: QuantityLimits::fromArray($data['quantityDetails'] ?? null),
        );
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
            'ean' => $this->ean,
            'categories' => $this->categories,
            'rootCategory' => $this->rootCategory,
            'ingredients' => $this->ingredients,
            'allergens' => $this->allergens,
            'storage' => $this->storage,
            'nutrition' => $this->nutrition,
            'nutriScore' => $this->nutriScore,
            'images' => $this->images,
            'manufacturer' => $this->manufacturer,
            'quantity' => $this->quantity,
        ];
    }
}
