<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests;

use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Support\CanonicalJson;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use RuntimeException;

/**
 * Produces the golden files from the fixtures through the real client. golden/ must stay byte-identical across the
 * PHP, Go and Rust ports. The clock is fixed at 2026-12-08 12:00:00 UTC (a Tuesday), request spacing has no effect.
 */
final class GoldenCases
{
    /** 2026-12-08T12:00:00Z */
    public const int NOW = 1_796_731_200;

    public static function fixture(string $name): string
    {
        $contents = file_get_contents(__DIR__.'/Fixtures/'.$name);

        if ($contents === false) {
            throw new RuntimeException('Missing fixture '.$name);
        }

        return $contents;
    }

    public static function response(string $fixture, int $status = 200): Response
    {
        return new Response($status, self::fixture($fixture), ['content-type' => 'application/json; charset=utf-8']);
    }

    /**
     * @return array<string, string> golden file name => canonical JSON
     */
    public static function all(): array
    {
        return [
            'product-page.json' => self::productPage(),
            'product.json' => self::product(),
            'products-many.json' => self::productsMany(),
            'suggestions.json' => self::suggestions(),
            'categories-tree.json' => self::categoriesTree(),
            'category-products.json' => self::categoryProducts(),
            'promotions-current.json' => self::promotionsCurrent(),
            'promotion.json' => self::promotion(),
            'stores-near.json' => self::storesNear(),
            'store.json' => self::store(),
            'recipes-search.json' => self::recipesSearch(),
            'recipe.json' => self::recipe(),
        ];
    }

    private static function fake(string $operation, string $fixture): FakeJumbo
    {
        $fake = new FakeJumbo(self::NOW);
        $fake->transport->on($operation, self::response($fixture));

        return $fake;
    }

    private static function productPage(): string
    {
        $fake = self::fake(FakeJumbo::SEARCH_PRODUCTS, 'search-keyword.json');

        return CanonicalJson::encode($fake->client()->products()->search(new SearchOptions('melk', limit: 4)));
    }

    private static function product(): string
    {
        $fake = self::fake(FakeJumbo::PRODUCT, 'product-milk.json');

        return CanonicalJson::encode($fake->client()->products()->get('771364CAN'));
    }

    private static function productsMany(): string
    {
        $fake = self::fake(FakeJumbo::PRODUCTS, 'products-batch.json');

        return CanonicalJson::encode($fake->client()->products()->many(['778088ZK', '0000000XX', '429024KGR', '771364CAN']));
    }

    private static function suggestions(): string
    {
        $fake = self::fake(FakeJumbo::SEARCH_SUGGESTIONS, 'suggestions.json');

        return CanonicalJson::encode($fake->client()->products()->suggest('mel'));
    }

    private static function categoriesTree(): string
    {
        $fake = self::fake(FakeJumbo::CATEGORIES_TREE, 'categories-tree.json');

        return CanonicalJson::encode($fake->client()->categories()->tree(4));
    }

    private static function categoryProducts(): string
    {
        $fake = self::fake(FakeJumbo::SEARCH_PRODUCTS, 'search-category.json');

        return CanonicalJson::encode($fake->client()->categories()->products('1460967906576', 0, 3));
    }

    private static function promotionsCurrent(): string
    {
        $fake = self::fake(FakeJumbo::PROMOTION_TAB, 'promotion-tab.json');

        return CanonicalJson::encode($fake->client()->promotions()->current());
    }

    private static function promotion(): string
    {
        $fake = self::fake(FakeJumbo::PROMOTION, 'promotion-detail.json');

        return CanonicalJson::encode($fake->client()->promotions()->get('3022915'));
    }

    private static function storesNear(): string
    {
        $fake = self::fake(FakeJumbo::STORES_BY_COORDINATES, 'stores-near-page0.json');

        return CanonicalJson::encode($fake->client()->stores()->near(52.0919, 5.1229, 0));
    }

    private static function store(): string
    {
        $fake = self::fake(FakeJumbo::STORE, 'store-detail.json');

        return CanonicalJson::encode($fake->client()->stores()->get('4735'));
    }

    private static function recipesSearch(): string
    {
        $fake = self::fake(FakeJumbo::SEARCH_RECIPES, 'recipes-search.json');

        return CanonicalJson::encode($fake->client()->recipes()->search('pasta', 0, 3));
    }

    private static function recipe(): string
    {
        $fake = self::fake(FakeJumbo::RECIPE, 'recipe-detail.json');

        return CanonicalJson::encode($fake->client()->recipes()->get('1001408', 4));
    }
}
