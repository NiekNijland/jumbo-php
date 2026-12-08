<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

/**
 * Builds raw product objects as the GraphQL API returns them (cards for search and batch results, detail for product).
 */
final class ProductFactory
{
    /**
     * @param  list<array<string, mixed>>  $promotions
     * @return array<string, mixed>
     */
    public static function card(string $sku = '771364CAN', string $title = 'Jumbo Halfvolle Melk 2 L', int $priceCents = 199, ?int $promoPriceCents = null, array $promotions = []): array
    {
        return [
            'sku' => $sku,
            'title' => $title,
            'subtitle' => '2 L',
            'brand' => 'Jumbo',
            'link' => '/producten/'.strtolower(str_replace(' ', '-', $title)).'-'.$sku,
            'image' => 'https://www.jumbo.com/dam-images/fit-in/360x360/Products/'.$sku.'.png',
            'weightMeasure' => 'ml',
            'netContent' => 2000.0,
            'availability' => ['isAvailable' => true, 'reason' => null],
            'price' => ['price' => $priceCents, 'promoPrice' => $promoPriceCents, 'pricePerUnit' => ['price' => 100, 'quantity' => '1', 'unit' => 'l']],
            'promotions' => $promotions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function promotion(string $id = '3024022', string $tag = '10% korting'): array
    {
        return [
            'id' => $id,
            'tags' => [['text' => $tag]],
            'start' => ['iso' => '2026-12-02T00:01:00+01:00'],
            'end' => ['iso' => '2026-12-27T23:59:59+01:00'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(string $sku = '771364CAN', string $title = 'Jumbo Halfvolle Melk 2 L', int $priceCents = 199): array
    {
        return [
            ...self::card($sku, $title, $priceCents),
            'ean' => '8717228611803',
            'rootCategory' => 'Zuivel, boter en eieren',
            'categories' => [['id' => 'SG8', 'name' => 'Zuivel, boter en eieren', 'path' => '/producten/zuivel,-boter-en-eieren/']],
            'ingredients' => ['Halfvolle MELK'],
            'storage' => 'Gekoeld bewaren (max. 7°C).',
            'productAllergens' => ['contains' => ['melk', 'lactose'], 'mayContain' => []],
            'nutritionsTable' => ['columns' => ['Voedingswaarden', 'Per 100 g'], 'rows' => [['Energie', '200.0 kJ'], ['', '48.0 kCal']]],
            'nutriScore' => null,
            'images' => [['image' => 'https://www.jumbo.com/dam-images/fit-in/720x720/Products/'.$sku.'_1.png', 'type' => 'IDShot']],
            'manufacturer' => ['address' => 'Jumbo Supermarkten B.V.', 'phone' => '0800-0220161', 'website' => 'Jumbo.com'],
            'quantityDetails' => ['maxAmount' => 99.0, 'minAmount' => 1.0, 'stepAmount' => 1.0, 'defaultAmount' => 1.0],
        ];
    }
}
