<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

/**
 * Builds raw promotion objects as the GraphQL API returns them.
 */
final class PromotionFactory
{
    /**
     * A period (runtime) of the promotion tab with one section.
     *
     * @param  list<array<string, mixed>>  $promotions
     * @return array<string, mixed>
     */
    public static function runtime(string $id = 'actieprijs_20261202-20261208', string $title = 'Nu in de aanbieding', array $promotions = []): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'shortTitle' => 'Nu geldig',
            'sections' => [['promotions' => $promotions === [] ? [self::summary()] : $promotions]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function summary(string $id = '3022915', string $title = 'Alle Wapenaer 48+ kaas stukken'): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'subtitle' => null,
            'tags' => [['text' => '1+1 gratis']],
            'url' => '/aanbiedingen/alle-wapenaer-48+-kaas-stukken/'.$id,
        ];
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, mixed>
     */
    public static function detail(string $id = '3022915', array $skus = ['771364CAN', '778088ZK']): array
    {
        return [
            'id' => $id,
            'title' => 'Alle Wapenaer 48+ kaas stukken',
            'group' => 'Week',
            'isKiesAndMix' => false,
            'url' => '/aanbiedingen/alle-wapenaer-48+-kaas-stukken/'.$id,
            'start' => ['iso' => '2026-12-02T00:01:00+01:00'],
            'end' => ['iso' => '2026-12-08T23:59:59+01:00'],
            'tags' => [['text' => '1+1 gratis']],
            'products' => array_map(static fn (string $sku): array => ['sku' => $sku], $skus),
        ];
    }
}
