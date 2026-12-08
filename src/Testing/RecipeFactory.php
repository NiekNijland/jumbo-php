<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

/**
 * Builds raw recipe objects as the GraphQL API returns them.
 */
final class RecipeFactory
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(string $id = '1001408', string $title = 'Pasta met Coquilles'): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'time' => 20,
            'link' => '/recepten/'.strtolower(str_replace(' ', '-', $title)).'-'.$id,
            'numberOfIngredients' => 13,
            'numberOfPersons' => 4,
            'calories' => 0,
            'course' => 'hoofdgerecht',
            'rating' => ['count' => 0, 'value' => 0],
        ];
    }

    /**
     * A recipe with one mapped and one unmapped ingredient.
     *
     * @return array<string, mixed>
     */
    public static function detail(string $id = '1001408', string $title = 'Pasta met Coquilles'): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'description' => 'Linguine met coquilles',
            'time' => 20,
            'course' => 'hoofdgerecht',
            'dishType' => 'pasta',
            'numberOfPersons' => 4,
            'fullImageUrl' => 'https://recipe-service.prod.cloud.jumbo.com/recipes/'.$id.'/image_560x560',
            'link' => '/recepten/'.strtolower(str_replace(' ', '-', $title)).'-'.$id,
            'instructions' => ['Maak de pangrattato.', 'Kook de linguine.'],
            'cookingTip' => '',
            'kitchenUtensils' => [],
            'ingredients' => [
                ['quantity' => '320 g', 'name' => 'linguine', 'product' => ['sku' => '83575ZK', 'title' => 'Grand\'Italia Linguine all\'Uovo 500 g', 'price' => ['price' => 249, 'promoPrice' => null]]],
                ['quantity' => '20 stuks', 'name' => 'coquilles', 'product' => null],
            ],
        ];
    }
}
