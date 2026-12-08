<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Integration;

use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Jumbo;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Opt-in live checks (JUMBO_LIVE_TESTS=1). Anonymous and read-only, low volume, with the default honest user agent
 * and the default request spacing. They stop on any block or challenge instead of working around it: after the
 * first access_denied or connection failure (a reset or stall at the edge is treated like a block) the remaining
 * tests are skipped.
 */
final class LiveJumboTest extends TestCase
{
    private const string SKU = '771364CAN';

    private const string CATEGORY_ID = '1460967906576';

    private static bool $blocked = false;

    protected function setUp(): void
    {
        if (getenv('JUMBO_LIVE_TESTS') !== '1') {
            $this->markTestSkipped('Opt in with JUMBO_LIVE_TESTS=1. Live tests only read public Jumbo data, for personal use.');
        }

        if (self::$blocked) {
            $this->markTestSkipped('Jumbo blocked, challenged or reset a request earlier in this run. Stopping, not working around it.');
        }
    }

    protected function tearDown(): void
    {
        sleep(2);
    }

    protected function onNotSuccessfulTest(Throwable $t): never
    {
        if ($t instanceof JumboException && in_array($t->reason, [Reason::AccessDenied, Reason::Connection], true)) {
            self::$blocked = true;
        }

        throw $t;
    }

    public function test_live_search_and_suggest(): void
    {
        $jumbo = new Jumbo;

        $page = $jumbo->products()->search(new SearchOptions('melk', limit: 5));
        $this->assertGreaterThan(0, $page->count);
        $this->assertNotSame([], $page->products);
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{3,}$/', $page->products[0]->sku);
        $this->assertNotNull($page->products[0]->priceCents);

        $this->assertNotSame([], $jumbo->products()->suggest('mel'));
    }

    public function test_live_product_detail_and_batch(): void
    {
        $jumbo = new Jumbo;

        $product = $jumbo->products()->get(self::SKU);
        $this->assertSame(self::SKU, $product->sku);
        $this->assertNotSame('', $product->title);
        $this->assertNotSame([], $product->categories);

        $many = $jumbo->products()->many([self::SKU]);
        $this->assertSame(self::SKU, $many[0]->sku);
    }

    public function test_live_an_unknown_product_is_not_found(): void
    {
        $this->expectException(JumboException::class);
        $this->expectExceptionMessage('Product not found.');

        (new Jumbo)->products()->get('0000000XX');
    }

    public function test_live_categories_tree_and_category_products(): void
    {
        $jumbo = new Jumbo;

        $tree = $jumbo->categories()->tree(2);
        $this->assertNotSame([], $tree);
        $this->assertNotSame('', $tree[0]->name);

        $page = $jumbo->categories()->products(self::CATEGORY_ID, 0, 5);
        $this->assertNotSame([], $page->products);
    }

    public function test_live_promotions_current_and_detail(): void
    {
        $jumbo = new Jumbo;

        $periods = $jumbo->promotions()->current();
        $this->assertNotSame([], $periods);

        $first = null;
        foreach ($periods as $period) {
            foreach ($period->promotions as $promotion) {
                $first ??= $promotion;
            }
        }

        $this->assertNotNull($first);
        $this->assertSame($first->id, $jumbo->promotions()->get($first->id)->id);
    }

    public function test_live_stores_near_utrecht_and_detail(): void
    {
        $jumbo = new Jumbo;

        $page = $jumbo->stores()->near(52.0919, 5.1229);
        $this->assertNotSame([], $page->stores);
        $this->assertCount(7, $page->stores[0]->openingHours->days);

        $this->assertSame('4735', $jumbo->stores()->get('4735')->id);
    }

    public function test_live_recipes_search_and_detail(): void
    {
        $jumbo = new Jumbo;

        $page = $jumbo->recipes()->search('pasta', 0, 3);
        $this->assertNotSame([], $page->recipes);

        $recipe = $jumbo->recipes()->get($page->recipes[0]->id, 4);
        $this->assertSame($page->recipes[0]->id, $recipe->id);
        $this->assertNotSame([], $recipe->ingredients);
    }
}
