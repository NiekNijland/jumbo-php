<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

use NiekNijland\Jumbo\Config;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Jumbo;

/**
 * Everything a consumer needs to test code that uses Jumbo without network or sleeping: a real client wired to a
 * scripted transport and a clock that records sleeps. Seed answers per operation, then inspect the recorded requests.
 */
final class FakeJumbo
{
    public const string SEARCH_PRODUCTS = 'SdkSearchProducts';

    public const string SEARCH_SUGGESTIONS = 'SdkSearchSuggestions';

    public const string PRODUCT = 'SdkProduct';

    public const string PRODUCTS = 'SdkProducts';

    public const string CATEGORIES_TREE = 'SdkCategoriesTree';

    public const string PROMOTION_TAB = 'SdkPromotionTab';

    public const string PROMOTION = 'SdkPromotion';

    public const string STORES_BY_COORDINATES = 'SdkStoresByCoordinates';

    public const string STORE = 'SdkStore';

    public const string SEARCH_RECIPES = 'SdkSearchRecipes';

    public const string RECIPE = 'SdkRecipe';

    public readonly FakeTransport $transport;

    public readonly FakeClock $clock;

    private readonly Jumbo $client;

    /**
     * @param  array<string, mixed>  $options  Config named arguments to override (for example readAttempts or requestInterval).
     */
    public function __construct(int $now = 1_800_000_000, array $options = [])
    {
        $this->transport = new FakeTransport;
        $this->clock = new FakeClock($now);

        $this->client = new Jumbo(new Config(...[
            ...$options,
            'transport' => $this->transport,
            'clock' => $this->clock,
        ]));
    }

    public function client(): Jumbo
    {
        return $this->client;
    }

    /**
     * Queues a GraphQL answer `{"data": {$field: $value}}` for an operation.
     */
    public function respond(string $operation, string $field, mixed $value): self
    {
        $this->transport->on($operation, Response::json(['data' => [$field => $value]]));

        return $this;
    }

    /**
     * Queues a search answer (see ProductFactory::card()); used by `products()->search()` and `categories()->products()`.
     *
     * @param  list<array<string, mixed>>  $products
     */
    public function seedSearch(array $products, ?int $count = null, int $start = 0): self
    {
        return $this->respond(self::SEARCH_PRODUCTS, 'searchProducts', ['count' => $count ?? count($products), 'start' => $start, 'products' => $products]);
    }

    /**
     * @param  list<string>  $queries
     */
    public function seedSuggestions(array $queries): self
    {
        return $this->respond(self::SEARCH_SUGGESTIONS, 'searchSuggestions', ['keywords' => array_map(static fn (string $query): array => ['query' => $query, 'displayText' => $query], $queries)]);
    }

    /**
     * Queues a product detail answer (see ProductFactory::detail()), or the unknown-product answer for null.
     *
     * @param  array<string, mixed>|null  $product
     */
    public function seedProduct(?array $product): self
    {
        return $this->respond(self::PRODUCT, 'product', $product);
    }

    /**
     * @param  list<array<string, mixed>>  $products
     */
    public function seedProducts(array $products): self
    {
        return $this->respond(self::PRODUCTS, 'products', $products);
    }

    /**
     * @param  list<array<string, mixed>>  $nodes  Raw nodes with name, seoURL and children.
     */
    public function seedCategories(array $nodes): self
    {
        return $this->respond(self::CATEGORIES_TREE, 'categoriesTree', $nodes);
    }

    /**
     * @param  list<array<string, mixed>>  $runtimes  See PromotionFactory::runtime().
     */
    public function seedPromotionTab(array $runtimes): self
    {
        return $this->respond(self::PROMOTION_TAB, 'promotionTab', ['id' => 'actieprijs', 'runtimes' => $runtimes]);
    }

    /**
     * @param  array<string, mixed>|null  $promotion  See PromotionFactory::detail(); null is the unknown-promotion answer.
     */
    public function seedPromotion(?array $promotion): self
    {
        return $this->respond(self::PROMOTION, 'promotion', $promotion);
    }

    /**
     * @param  list<array<string, mixed>>  $stores  See StoreFactory::item().
     */
    public function seedStores(array $stores, ?int $totalCount = null, int $totalPages = 1, int $page = 0): self
    {
        return $this->respond(self::STORES_BY_COORDINATES, 'storesByCoordinates', ['totalCount' => $totalCount ?? count($stores), 'totalPages' => $totalPages, 'page' => $page, 'stores' => $stores]);
    }

    /**
     * @param  array<string, mixed>|null  $store  See StoreFactory::detail(); null is the unknown-store answer.
     */
    public function seedStore(?array $store): self
    {
        return $this->respond(self::STORE, 'storeV2', $store);
    }

    /**
     * @param  list<array<string, mixed>>  $recipes  See RecipeFactory::summary().
     */
    public function seedRecipes(array $recipes, ?int $count = null, int $start = 0): self
    {
        return $this->respond(self::SEARCH_RECIPES, 'searchRecipes', ['count' => $count ?? count($recipes), 'start' => $start, 'items' => $recipes]);
    }

    /**
     * @param  array<string, mixed>|null  $recipe  See RecipeFactory::detail(); null is the unknown-recipe answer.
     */
    public function seedRecipe(?array $recipe): self
    {
        return $this->respond(self::RECIPE, 'recipe', $recipe);
    }

    /**
     * Queues a GraphQL error answer (HTTP 200, `data` null) with an extension code such as UNAUTHENTICATED.
     */
    public function seedGraphqlError(string $operation, string $code = 'INTERNAL_SERVER_ERROR'): self
    {
        $this->transport->on($operation, Response::json(['data' => null, 'errors' => [['message' => 'internal detail that never reaches callers', 'extensions' => ['code' => $code]]]]));

        return $this;
    }
}
