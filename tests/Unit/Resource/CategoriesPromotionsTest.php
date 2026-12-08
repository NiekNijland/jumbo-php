<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Resource;

use NiekNijland\Jumbo\Data\ProductPage;
use NiekNijland\Jumbo\Data\Promotion;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\FakeTransport;
use NiekNijland\Jumbo\Testing\ProductFactory;
use NiekNijland\Jumbo\Testing\PromotionFactory;
use NiekNijland\Jumbo\Tests\GoldenCases;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\TestCase;

final class CategoriesPromotionsTest extends TestCase
{
    use JumboAssertions;

    public function test_the_category_tree_is_mapped_and_requests_the_depth(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::CATEGORIES_TREE, GoldenCases::response('categories-tree.json'));

        $tree = $fake->client()->categories()->tree(4);

        $this->assertSame(['depth' => 4, 'megaMenuEnabled' => true], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('Kerst', $tree[0]->name);
        $this->assertSame('/inspiratie/kerst/assortiment', $tree[0]->path);
        $this->assertSame([], $tree[0]->children);
        $this->assertSame('Aardappelen, groente en fruit', $tree[2]->name);
        $this->assertSame('Aardappelen', $tree[2]->children[2]->name);
        $this->assertSame('Ongeschilde aardappelen', $tree[2]->children[2]->children[0]->name);
    }

    public function test_the_tree_depth_is_validated_and_a_missing_tree_is_invalid(): void
    {
        $fake = new FakeJumbo;

        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $fake->client()->categories()->tree(0));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): array => $fake->client()->categories()->tree(5));
        $this->assertSame([], $fake->transport->requests());

        $fake->transport->on(FakeJumbo::CATEGORIES_TREE, Response::json(['data' => ['other' => []]]));
        $this->assertJumboError(Reason::InvalidResponse, static fn (): array => $fake->client()->categories()->tree());
    }

    public function test_an_empty_tree_is_an_empty_list(): void
    {
        $fake = new FakeJumbo;
        $fake->seedCategories([]);

        $this->assertSame([], $fake->client()->categories()->tree());
    }

    public function test_category_products_search_by_category_id(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::SEARCH_PRODUCTS, GoldenCases::response('search-category.json'));

        $page = $fake->client()->categories()->products('1460967906576', 0, 3);

        $this->assertSame(['input' => ['searchType' => 'category', 'searchTerms' => '1460967906576', 'offSet' => 0, 'limit' => 3]], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertNotSame([], $page->products);
        $this->assertGreaterThan(0, $page->count);
    }

    public function test_category_products_validate_before_any_request(): void
    {
        $fake = new FakeJumbo;

        $this->assertJumboError(Reason::InvalidArgument, static fn (): ProductPage => $fake->client()->categories()->products('/producten/zuivel'));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): ProductPage => $fake->client()->categories()->products('1460967906576', -1));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): ProductPage => $fake->client()->categories()->products('1460967906576', 0, 101));
        $this->assertSame([], $fake->transport->requests());
    }

    public function test_the_promotion_tab_maps_periods_with_dates_and_tags(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PROMOTION_TAB, GoldenCases::response('promotion-tab.json'));

        $periods = $fake->client()->promotions()->current();

        $this->assertSame(['id' => 'actieprijs'], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('actieprijs_20261202-20261208', $periods[0]->id);
        $this->assertSame('2026-12-02', $periods[0]->startsOn);
        $this->assertSame('2026-12-08', $periods[0]->endsOn);
        $this->assertSame('wa45_spellen', $periods[0]->promotions[0]->id);
        $this->assertSame(['50% korting', 'Online spellen spelen'], $periods[0]->promotions[0]->tags);
        $this->assertNull($periods[0]->promotions[1]->subtitle);
        $this->assertSame('https://www.jumbo.com/aanbiedingen/alle-gourmet-of-pizzarette/3022726', $periods[0]->promotions[1]->url);
    }

    public function test_the_factory_runtime_maps_through_the_client(): void
    {
        $fake = new FakeJumbo;
        $fake->seedPromotionTab([PromotionFactory::runtime()]);

        $periods = $fake->client()->promotions()->current();

        $this->assertCount(1, $periods);
        $this->assertSame('3022915', $periods[0]->promotions[0]->id);
    }

    public function test_a_missing_tab_is_invalid(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PROMOTION_TAB, Response::json(['data' => ['promotionTab' => null]]));

        $this->assertJumboError(Reason::InvalidResponse, static fn (): array => $fake->client()->promotions()->current());
    }

    public function test_a_promotion_maps_dates_tags_and_skus(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PROMOTION, GoldenCases::response('promotion-detail.json'));

        $promotion = $fake->client()->promotions()->get('3022915');

        $this->assertSame(['id' => '3022915'], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('Week', $promotion->group);
        $this->assertFalse($promotion->isKiesAndMix);
        $this->assertSame('2026-12-02T00:01:00+01:00', $promotion->startsAt);
        $this->assertSame(['1+1 gratis'], $promotion->tags);
        $this->assertSame(['584567KGR', '337890KGR', '532616KGR', '337888KGR', '584558KGR'], $promotion->skus);
    }

    public function test_an_unknown_promotion_is_not_found_and_ids_are_validated(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::PROMOTION, GoldenCases::response('promotion-null.json'));

        $exception = $this->assertJumboError(Reason::NotFound, static fn (): Promotion => $fake->client()->promotions()->get('999'));
        $this->assertSame('Promotion not found.', $exception->getMessage());

        $before = count($fake->transport->requests());
        $this->assertJumboError(Reason::InvalidArgument, static fn (): Promotion => $fake->client()->promotions()->get('bad id!'));
        $this->assertCount($before, $fake->transport->requests());

        $fake->transport->on(FakeJumbo::PROMOTION, Response::json(['data' => []]));
        $this->assertJumboError(Reason::InvalidResponse, static fn (): Promotion => $fake->client()->promotions()->get('3022915'));
    }

    public function test_the_promotion_factory_detail_maps_through_the_client(): void
    {
        $fake = new FakeJumbo;
        $fake->seedPromotion(PromotionFactory::detail('55', ['1AB']));

        $this->assertSame(['1AB'], $fake->client()->promotions()->get('55')->skus);
        $this->assertSame('1AB', ProductFactory::card('1AB')['sku']);
    }
}
