<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Resource;

use NiekNijland\Jumbo\Data\ProductSummary;
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Data\Sort;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\Request;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\FakeTransport;
use NiekNijland\Jumbo\Testing\ProductFactory;
use NiekNijland\Jumbo\Tests\GoldenCases;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\TestCase;

final class ProductsTest extends TestCase
{
    use JumboAssertions;

    private function fixture(string $operation, string $fixture, int $status = 200): FakeJumbo
    {
        $fake = new FakeJumbo(GoldenCases::NOW);
        $fake->transport->on($operation, GoldenCases::response($fixture, $status));

        return $fake;
    }

    public function test_search_sends_the_documented_variables_and_maps_the_page(): void
    {
        $fake = $this->fixture(FakeJumbo::SEARCH_PRODUCTS, 'search-keyword.json');

        $page = $fake->client()->products()->search(new SearchOptions(' melk ', 0, 4));

        $request = $fake->transport->requests()[0];
        $this->assertSame('SdkSearchProducts', FakeTransport::operation($request));
        $this->assertSame(['input' => ['searchType' => 'keyword', 'searchTerms' => 'melk', 'offSet' => 0, 'limit' => 4]], FakeTransport::variables($request));
        $this->assertSame(321, $page->count);
        $this->assertSame(0, $page->offset);
        $this->assertSame(4, $page->limit);
        $this->assertCount(4, $page->products);
        $this->assertTrue($page->hasNextPage());

        $first = $page->products[0];
        $this->assertSame('293407STK', $first->sku);
        $this->assertSame('Campina Langlekker Halfvolle Melk 1 L', $first->title);
        $this->assertSame('1 liter', $first->subtitle);
        $this->assertSame('Campina', $first->brand);
        $this->assertSame('https://www.jumbo.com/producten/campina-langlekker-halfvolle-melk-1-l-293407STK', $first->url);
        $this->assertStringStartsWith('https://www.jumbo.com/dam-images/fit-in/360x360/Products/', (string) $first->imageUrl);
        $this->assertSame(179, $first->priceCents);
        $this->assertNull($first->promoPriceCents);
        $this->assertSame(179, $first->unitPrice?->priceCents);
        $this->assertSame('l', $first->unitPrice->unit);
        $this->assertSame('1', $first->unitPrice->quantity);
        $this->assertTrue($first->available);
        $this->assertNull($first->availabilityReason);
        $this->assertSame([], $first->promotions);
        $this->assertSame('ml', $first->weightMeasure);
        $this->assertSame(1000.0, $first->netContent);
    }

    public function test_every_sort_and_the_promo_filter_reach_the_variables(): void
    {
        $upstream = ['price_asc' => 'PRICE_ASC', 'price_desc' => 'PRICE_DESC', 'price_per_unit_asc' => 'PRICE_PER_WEIGHT_MEASURE_ASC', 'rank_a' => 'RANK_A', 'rank_b' => 'RANK_B'];

        foreach (Sort::cases() as $sort) {
            $fake = new FakeJumbo(options: ['requestInterval' => 0]);
            $fake->seedSearch([]);

            $fake->client()->products()->search(new SearchOptions('melk', sort: $sort, onlyPromotions: true));

            $input = FakeTransport::variables($fake->transport->requests()[0])['input'];
            $this->assertIsArray($input);
            $this->assertSame($upstream[$sort->value], $input['sort']);
            $this->assertSame(['key' => 'Aanbiedingen', 'values' => ['Aanbiedingen']], $input['filters']);
        }
    }

    public function test_the_promo_fixture_carries_promo_prices_and_promotions(): void
    {
        $page = $this->fixture(FakeJumbo::SEARCH_PRODUCTS, 'search-promo.json')->client()->products()->search(new SearchOptions('melk', limit: 3, onlyPromotions: true));

        $product = $page->products[0];
        $this->assertSame(1116, $product->priceCents);
        $this->assertSame(1004, $product->promoPriceCents);
        $this->assertSame('3024022', $product->promotions[0]->id);
        $this->assertSame(['10% korting', 'Alleen online'], $product->promotions[0]->tags);
        $this->assertSame('2026-12-02T00:01:00+01:00', $product->promotions[0]->startsAt);
        $this->assertSame('2026-12-27T23:59:59+01:00', $product->promotions[0]->endsAt);
        $this->assertSame(57, $page->count);
    }

    public function test_an_empty_result_is_an_empty_page(): void
    {
        $page = $this->fixture(FakeJumbo::SEARCH_PRODUCTS, 'search-empty.json')->client()->products()->search(new SearchOptions('qzxwvkjh', limit: 3));

        $this->assertSame([], $page->products);
        $this->assertSame(0, $page->count);
        $this->assertFalse($page->hasNextPage());
    }

    public function test_the_page_is_deduplicated_by_sku_and_may_exceed_the_limit(): void
    {
        $fake = new FakeJumbo;
        $fake->seedSearch([ProductFactory::card('1AB', 'First'), ProductFactory::card('2AB'), ProductFactory::card('1AB', 'Duplicate'), ProductFactory::card('3AB')], 10, 20);

        $page = $fake->client()->products()->search(new SearchOptions('x', 20, 2));

        $this->assertSame(['1AB', '2AB', '3AB'], array_map(static fn (ProductSummary $product): string => $product->sku, $page->products));
        $this->assertSame('First', $page->products[0]->title);
        $this->assertSame(20, $page->offset);
        $this->assertSame(2, $page->limit);
    }

    public function test_the_offset_falls_back_to_the_requested_one_when_start_is_missing(): void
    {
        $fake = new FakeJumbo;
        $fake->respond(FakeJumbo::SEARCH_PRODUCTS, 'searchProducts', ['count' => 3, 'products' => [ProductFactory::card('1AB')]]);

        $this->assertSame(7, $fake->client()->products()->search(new SearchOptions('x', 7))->offset);
    }

    public function test_has_next_page_follows_offset_plus_returned_against_count(): void
    {
        $cases = [[0, 25, 25, 26, true], [0, 25, 25, 25, false], [50, 25, 10, 60, false], [50, 25, 10, 61, true]];

        foreach ($cases as [$offset, $limit, $returned, $count, $expected]) {
            $fake = new FakeJumbo;
            $fake->seedSearch(array_map(static fn (int $i): array => ProductFactory::card($i.'AB'), range(1, $returned)), $count, $offset);

            $this->assertSame($expected, $fake->client()->products()->search(new SearchOptions('x', $offset, $limit))->hasNextPage(), $offset.'/'.$returned.'/'.$count);
        }
    }

    public function test_search_validation_happens_before_any_request(): void
    {
        $fake = new FakeJumbo;

        $this->assertJumboError(Reason::InvalidArgument, static fn (): SearchOptions => new SearchOptions(''));
        $this->assertSame([], $fake->transport->requests());
    }

    public function test_get_maps_the_full_detail(): void
    {
        $fake = $this->fixture(FakeJumbo::PRODUCT, 'product-milk.json');

        $product = $fake->client()->products()->get('771364CAN');

        $this->assertSame(['sku' => '771364CAN'], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('SdkProduct', FakeTransport::operation($fake->transport->requests()[0]));
        $this->assertSame('771364CAN', $product->sku);
        $this->assertSame('8717228611803', $product->ean);
        $this->assertSame('Zuivel, boter en eieren', $product->rootCategory);
        $this->assertCount(3, $product->categories);
        $this->assertSame('1460967906576', $product->categories[2]->id);
        $this->assertSame('Halfvolle melk', $product->categories[2]->name);
        $this->assertSame('/producten/zuivel,-boter-en-eieren/verse-melk/halfvolle-melk/', $product->categories[2]->path);
        $this->assertSame(['Halfvolle MELK'], $product->ingredients);
        $this->assertSame(['melk', 'lactose'], $product->allergens->contains);
        $this->assertSame([], $product->allergens->mayContain);
        $this->assertStringStartsWith('Gekoeld bewaren', (string) $product->storage);
        $this->assertSame(['Voedingswaarden', 'Per 100 g', 'Per 250 ml'], $product->nutrition?->columns);
        $this->assertSame(['Energie', '200.0 kJ', '501.0 kJ'], $product->nutrition->rows[0]);
        $this->assertSame(['', '48.0 kCal', '119.0 kCal'], $product->nutrition->rows[1]);
        $this->assertCount(9, $product->nutrition->rows);
        $this->assertNull($product->nutriScore);
        $this->assertCount(2, $product->images);
        $this->assertSame('IDShot', $product->images[0]->type);
        $this->assertStringContainsString('720x720', $product->images[0]->url);
        $this->assertSame('0800-0220161', $product->manufacturer?->phone);
        $this->assertSame('Jumbo.com', $product->manufacturer->website);
        $this->assertSame(1.0, $product->quantity?->min);
        $this->assertSame(99.0, $product->quantity->max);
        $this->assertSame(1.0, $product->quantity->step);
        $this->assertSame(1.0, $product->quantity->default);
        $this->assertSame(199, $product->priceCents);
    }

    public function test_a_product_without_nutrition_or_ingredients_maps_to_nulls_and_empty_lists(): void
    {
        $product = $this->fixture(FakeJumbo::PRODUCT, 'product-no-nutrition.json')->client()->products()->get('778088ZK');

        $this->assertNull($product->nutrition);
        $this->assertSame([], $product->ingredients);
        $this->assertNull($product->storage);
        $this->assertSame([], $product->allergens->contains);
        $this->assertSame('2+1 gratis', $product->promotions[0]->tags[0]);
        $this->assertSame(749, $product->priceCents);
        $this->assertSame(62, $product->unitPrice?->priceCents);
        $this->assertSame('pieces', $product->unitPrice->unit);
    }

    public function test_an_untyped_nutrition_table_keeps_nulls_empty_cells_and_ragged_rows(): void
    {
        $product = $this->fixture(FakeJumbo::PRODUCT, 'product-promo.json')->client()->products()->get('74004DSL');

        $this->assertSame(['Voedingswaarden', null, 'Per 100 ml', 'Per 100 ml, %ADH', 'Per 200 ml', 'Per 200 ml, %ADH'], $product->nutrition?->columns);
        $this->assertSame(['Energie', '', '202.0 kJ', '', '404.0 kJ', '5.0%'], $product->nutrition->rows[0]);
        $this->assertSame(1004, $product->promoPriceCents);
        $this->assertSame(['melk'], $product->allergens->contains);
    }

    public function test_an_unknown_sku_is_not_found(): void
    {
        $fake = $this->fixture(FakeJumbo::PRODUCT, 'error-product-null.json');

        $exception = $this->assertJumboError(Reason::NotFound, static fn (): mixed => $fake->client()->products()->get('0000000XX'));

        $this->assertSame('Product not found.', $exception->getMessage());
        $this->assertNull($exception->status);
    }

    public function test_a_response_without_the_product_field_is_invalid(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PRODUCT, Response::json(['data' => ['other' => 1]]));

        $this->assertJumboError(Reason::InvalidResponse, static fn (): mixed => $fake->client()->products()->get('771364CAN'));
    }

    public function test_get_validates_the_sku_before_any_request(): void
    {
        $fake = new FakeJumbo;

        $this->assertJumboError(Reason::InvalidArgument, static fn (): mixed => $fake->client()->products()->get('771364can'));
        $this->assertSame([], $fake->transport->requests());
    }

    public function test_many_returns_the_response_order_and_drops_unknown_skus(): void
    {
        $fake = $this->fixture(FakeJumbo::PRODUCTS, 'products-batch.json');

        $products = $fake->client()->products()->many(['778088ZK', '0000000XX', '429024KGR', '771364CAN']);

        $this->assertSame(['skus' => ['778088ZK', '0000000XX', '429024KGR', '771364CAN']], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame(['778088ZK', '429024KGR', '771364CAN'], array_map(static fn (ProductSummary $product): string => $product->sku, $products));
        $this->assertSame('wa49_rollade', $products[1]->promotions[0]->id);
        $this->assertSame(['7,99 per 900 gram'], $products[1]->promotions[0]->tags);
    }

    public function test_many_validates_before_any_request_and_accepts_fifty(): void
    {
        $fake = new FakeJumbo;
        $client = $fake->client()->products();

        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $client->many([]));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $client->many(['771364CAN', '771364CAN']));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $client->many(['nope']));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $client->many(array_map(static fn (int $i): string => $i.'AB', range(1, 51))));
        $this->assertSame([], $fake->transport->requests());

        $fake->seedProducts([]);
        $this->assertSame([], $client->many(array_map(static fn (int $i): string => $i.'AB', range(1, 50))));
        $this->assertCount(1, $fake->transport->requests());
    }

    public function test_many_rejects_a_malformed_list(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PRODUCTS, Response::json(['data' => ['products' => 'x']]));

        $this->assertJumboError(Reason::InvalidResponse, static fn (): array => $fake->client()->products()->many(['771364CAN']));
    }

    public function test_suggest_maps_keywords(): void
    {
        $fake = $this->fixture(FakeJumbo::SEARCH_SUGGESTIONS, 'suggestions.json');

        $suggestions = $fake->client()->products()->suggest(' mel ');

        $this->assertSame(['input' => ['searchTerms' => 'mel']], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertCount(5, $suggestions);
        $this->assertSame('halfvolle melk', $suggestions[1]->query);
        $this->assertSame('halfvolle melk', $suggestions[1]->displayText);
    }

    public function test_suggest_validates_and_tolerates_no_keywords(): void
    {
        $fake = new FakeJumbo;

        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $fake->client()->products()->suggest('  '));
        $this->assertSame([], $fake->transport->requests());

        $fake->respond(FakeJumbo::SEARCH_SUGGESTIONS, 'searchSuggestions', ['keywords' => null]);
        $this->assertSame([], $fake->client()->products()->suggest('mel'));
    }

    public function test_malformed_products_are_invalid_responses(): void
    {
        $cases = [
            ['sku' => 5, 'title' => 'x'],
            ['sku' => '1AB'],
            ['sku' => '1AB', 'title' => 'x', 'price' => 'free'],
            ['sku' => '1AB', 'title' => 'x', 'promotions' => 'none'],
            ['sku' => '1AB', 'title' => 'x', 'promotions' => [['tags' => []]]],
            ['sku' => '1AB', 'title' => 'x', 'availability' => 'yes'],
        ];

        foreach ($cases as $card) {
            $fake = new FakeJumbo;
            $fake->seedSearch([$card]);

            $this->assertJumboError(Reason::InvalidResponse, static fn (): mixed => $fake->client()->products()->search(new SearchOptions('x')));
        }
    }

    public function test_a_missing_count_is_invalid(): void
    {
        $fake = new FakeJumbo;
        $fake->respond(FakeJumbo::SEARCH_PRODUCTS, 'searchProducts', ['products' => []]);

        $this->assertJumboError(Reason::InvalidResponse, static fn (): mixed => $fake->client()->products()->search(new SearchOptions('x')));
    }

    public function test_iterate_walks_pages_by_returned_count_and_deduplicates(): void
    {
        $fake = new FakeJumbo(options: ['requestInterval' => 0]);
        $fake->transport->on(
            FakeJumbo::SEARCH_PRODUCTS,
            Response::json(['data' => ['searchProducts' => ['count' => 5, 'start' => 0, 'products' => [ProductFactory::card('1AB'), ProductFactory::card('2AB')]]]]),
            Response::json(['data' => ['searchProducts' => ['count' => 5, 'start' => 2, 'products' => [ProductFactory::card('2AB'), ProductFactory::card('3AB'), ProductFactory::card('4AB')]]]]),
        );

        $skus = [];
        foreach ($fake->client()->products()->iterate(new SearchOptions('x', limit: 2)) as $product) {
            $skus[] = $product->sku;
        }

        $this->assertSame(['1AB', '2AB', '3AB', '4AB'], $skus);
        $offsets = array_map(static fn (Request $request): mixed => FakeTransport::variables($request)['input']['offSet'], $fake->transport->requests());
        $this->assertSame([0, 2], $offsets);
    }

    public function test_iterate_stops_at_max_pages_on_an_empty_page_and_is_lazy(): void
    {
        $fake = new FakeJumbo(options: ['requestInterval' => 0]);
        $fake->transport->queue(
            Response::json(['data' => ['searchProducts' => ['count' => 100, 'start' => 0, 'products' => [ProductFactory::card('1AB')]]]]),
            Response::json(['data' => ['searchProducts' => ['count' => 100, 'start' => 1, 'products' => [ProductFactory::card('2AB')]]]]),
            Response::json(['data' => ['searchProducts' => ['count' => 100, 'start' => 2, 'products' => [ProductFactory::card('3AB')]]]]),
        );

        $generator = $fake->client()->products()->iterate(new SearchOptions('x', limit: 1), 2);
        $this->assertSame([], $fake->transport->requests());

        $this->assertSame(['1AB', '2AB'], array_map(static fn (ProductSummary $product): string => $product->sku, iterator_to_array($generator, false)));
        $this->assertCount(2, $fake->transport->requests());

        $empty = new FakeJumbo(options: ['requestInterval' => 0]);
        $empty->seedSearch([], 10);
        $this->assertSame([], iterator_to_array($empty->client()->products()->iterate(new SearchOptions('x')), false));
        $this->assertCount(1, $empty->transport->requests());
    }

    public function test_iterate_has_a_hard_cap_and_validates_eagerly(): void
    {
        $fake = new FakeJumbo;
        $products = $fake->client()->products();

        $this->assertJumboError(Reason::InvalidArgument, static fn (): mixed => $products->iterate(new SearchOptions('x'), 0));
        $exception = $this->assertJumboError(Reason::InvalidArgument, static fn (): mixed => $products->iterate(new SearchOptions('x'), 21));
        $this->assertSame('The maxPages must be between 1 and 20.', $exception->getMessage());
        $this->assertSame([], $fake->transport->requests());

        $endless = new FakeJumbo(options: ['requestInterval' => 0]);
        $endless->transport->queue(...array_map(
            static fn (int $page): Response => Response::json(['data' => ['searchProducts' => ['count' => 1000, 'start' => $page, 'products' => [ProductFactory::card($page.'AB')]]]]),
            range(0, 19),
        ));
        $all = iterator_to_array($endless->client()->products()->iterate(new SearchOptions('x', limit: 1), 20), false);

        $this->assertCount(20, $all);
        $this->assertCount(20, $endless->transport->requests());
    }

    public function test_the_fake_factories_produce_mappable_cards(): void
    {
        $fake = new FakeJumbo;
        $fake->seedSearch([ProductFactory::card('1AB', 'Promo Melk', 300, 250, [ProductFactory::promotion('9', '2 voor 1')])]);

        $product = $fake->client()->products()->search(new SearchOptions('x'))->products[0];

        $this->assertSame(250, $product->promoPriceCents);
        $this->assertSame(['2 voor 1'], $product->promotions[0]->tags);
        $this->assertSame('https://www.jumbo.com/producten/promo-melk-1AB', $product->url);
    }
}
