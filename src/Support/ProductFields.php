<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Support;

use NiekNijland\Jumbo\Data\ProductPromotion;
use NiekNijland\Jumbo\Data\UnitPrice;
use SensitiveParameter;

/**
 * The fields search cards, batch results and product detail have in common.
 *
 * @phpstan-type CommonFields array{sku: string, title: string, subtitle: string|null, brand: string|null, url: string|null, imageUrl: string|null, priceCents: int|null, promoPriceCents: int|null, unitPrice: UnitPrice|null, available: bool|null, availabilityReason: string|null, promotions: list<ProductPromotion>, weightMeasure: string|null, netContent: int|float|null}
 */
final class ProductFields
{
    /**
     * @param  array<string, mixed>  $data
     * @return CommonFields
     */
    public static function common(#[SensitiveParameter] array $data): array
    {
        $price = Json::section($data['price'] ?? null);
        $availability = Json::section($data['availability'] ?? null);

        return [
            'sku' => Json::string($data['sku'] ?? null),
            'title' => Json::string($data['title'] ?? null),
            'subtitle' => Json::optionalString($data['subtitle'] ?? null),
            'brand' => Json::optionalString($data['brand'] ?? null),
            'url' => Text::absoluteUrl($data['link'] ?? null),
            'imageUrl' => Text::absoluteUrl($data['image'] ?? null),
            'priceCents' => self::cents($price['price'] ?? null),
            'promoPriceCents' => self::cents($price['promoPrice'] ?? null),
            'unitPrice' => UnitPrice::fromArray($price['pricePerUnit'] ?? null),
            'available' => Json::optionalBoolean($availability['isAvailable'] ?? null),
            'availabilityReason' => Json::optionalString($availability['reason'] ?? null),
            'promotions' => array_map(ProductPromotion::fromArray(...), Json::optionalObjects($data['promotions'] ?? null)),
            'weightMeasure' => Json::optionalString($data['weightMeasure'] ?? null),
            'netContent' => Json::optionalNumber($data['netContent'] ?? null),
        ];
    }

    /**
     * Integer cents exactly as upstream sent them; null when absent, negative or not whole.
     */
    public static function cents(#[SensitiveParameter] mixed $value): ?int
    {
        $cents = Json::optionalInteger($value);

        return $cents === null || $cents < 0 ? null : $cents;
    }
}
