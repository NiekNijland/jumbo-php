<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Resource;

use NiekNijland\Jumbo\Data\Recipe;
use NiekNijland\Jumbo\Data\RecipePage;
use NiekNijland\Jumbo\Data\Store;
use NiekNijland\Jumbo\Data\StorePage;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\FakeTransport;
use NiekNijland\Jumbo\Testing\RecipeFactory;
use NiekNijland\Jumbo\Testing\StoreFactory;
use NiekNijland\Jumbo\Tests\GoldenCases;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\TestCase;

final class StoresRecipesTest extends TestCase
{
    use JumboAssertions;

    public function test_stores_near_sends_string_coordinates_and_maps_the_page(): void
    {
        $fake = new FakeJumbo(GoldenCases::NOW);
        $fake->transport->on(FakeJumbo::STORES_BY_COORDINATES, GoldenCases::response('stores-near-page0.json'));

        $page = $fake->client()->stores()->near(52.0919, 5.1229);

        $this->assertSame(['input' => ['latitude' => '52.0919', 'longitude' => '5.1229', 'page' => 0]], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame(29, $page->totalCount);
        $this->assertSame(3, $page->totalPages);
        $this->assertSame(0, $page->page);
        $this->assertCount(3, $page->stores);

        $store = $page->stores[0];
        $this->assertSame('8041', $store->id);
        $this->assertSame(52.09271, $store->latitude);
        $this->assertSame(0.55, $store->distanceKm);
        $this->assertSame('07:00', $store->openingHours->day('monday')?->opensAtUtc);
        $this->assertSame('08:00', $store->openingHours->day('monday')->opensAt);
        $this->assertNull($store->openingHours->day('nonday'));
        $this->assertNull($store->phone);
        $this->assertNull($store->facilities);
    }

    public function test_the_second_page_is_requested_and_reported(): void
    {
        $fake = new FakeJumbo(GoldenCases::NOW);
        $fake->transport->on(FakeJumbo::STORES_BY_COORDINATES, GoldenCases::response('stores-near-page1.json'));

        $page = $fake->client()->stores()->near(52.0919, 5.1229, 1);

        $this->assertSame(1, FakeTransport::variables($fake->transport->requests()[0])['input']['page']);
        $this->assertSame(1, $page->page);
    }

    public function test_stores_near_validates_before_any_request(): void
    {
        $fake = new FakeJumbo;
        $stores = $fake->client()->stores();

        $this->assertJumboError(Reason::InvalidArgument, static fn (): StorePage => $stores->near(91.0, 5.0));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): StorePage => $stores->near(-91.0, 5.0));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): StorePage => $stores->near(52.0, 181.0));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): StorePage => $stores->near(52.0, 5.0, -1));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): StorePage => $stores->near(NAN, 5.0));
        $this->assertSame([], $fake->transport->requests());
    }

    public function test_store_detail_maps_phone_facilities_and_exceptions(): void
    {
        $fake = new FakeJumbo(GoldenCases::NOW);
        $fake->transport->on(FakeJumbo::STORE, GoldenCases::response('store-detail.json'));

        $store = $fake->client()->stores()->get('4735');

        $this->assertSame(['storeId' => '4735'], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('0302027460', $store->phone);
        $this->assertTrue($store->homeDelivery);
        $this->assertFalse($store->collection);
        $this->assertSame('NONE', $store->facilities?->pickUpType);
        $this->assertTrue($store->facilities->selfScan);
        $this->assertNull($store->distanceKm);
        $this->assertCount(9, $store->exceptions);
        $this->assertNull($store->exceptions[3]->startsOn);
        $this->assertSame('2026-12-24T23:01:00Z', $store->exceptions[3]->endsOn);
    }

    public function test_the_local_hours_follow_dst_from_the_clock(): void
    {
        $winter = new FakeJumbo(GoldenCases::NOW);
        $winter->seedStore(StoreFactory::detail());
        $this->assertSame(['08:00', '20:00'], $this->mondayLocal($winter));

        $summer = new FakeJumbo(1_782_043_200);
        $summer->seedStore(StoreFactory::detail());
        $this->assertSame(['09:00', '21:00'], $this->mondayLocal($summer));

        $lateEveningUtc = new FakeJumbo(1_796_680_800 - 1);
        $lateEveningUtc->seedStore(StoreFactory::detail());
        $this->assertSame(['08:00', '20:00'], $this->mondayLocal($lateEveningUtc));
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function mondayLocal(FakeJumbo $fake): array
    {
        $monday = $fake->client()->stores()->get('4735')->openingHours->day('monday');

        return [$monday?->opensAt, $monday?->closesAt];
    }

    public function test_an_unknown_store_is_not_found_and_ids_are_validated(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::STORE, GoldenCases::response('store-null.json'));

        $exception = $this->assertJumboError(Reason::NotFound, static fn (): Store => $fake->client()->stores()->get('9999999'));
        $this->assertSame('Store not found.', $exception->getMessage());

        $before = count($fake->transport->requests());
        $this->assertJumboError(Reason::InvalidArgument, static fn (): Store => $fake->client()->stores()->get('not-an-id'));
        $this->assertCount($before, $fake->transport->requests());

        $fake->transport->on(FakeJumbo::STORE, Response::json(['data' => []]));
        $this->assertJumboError(Reason::InvalidResponse, static fn (): Store => $fake->client()->stores()->get('4735'));
    }

    public function test_recipe_search_maps_summaries(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::SEARCH_RECIPES, GoldenCases::response('recipes-search.json'));

        $page = $fake->client()->recipes()->search(' pasta ', 0, 3);

        $this->assertSame(['input' => ['searchTerms' => 'pasta', 'offSet' => 0, 'limit' => 3]], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertCount(3, $page->recipes);
        $this->assertSame('1001408', $page->recipes[0]->id);
        $this->assertSame(20, $page->recipes[0]->minutes);
        $this->assertSame('https://www.jumbo.com/recepten/pasta-met-coquilles-1001408', $page->recipes[0]->url);
        $this->assertSame(0, $page->offset);
        $this->assertSame(3, $page->limit);
    }

    public function test_recipe_search_allows_fifty_and_validates(): void
    {
        $fake = new FakeJumbo;
        $fake->seedRecipes([RecipeFactory::summary()]);

        $fake->client()->recipes()->search('pasta', 0, 50);
        $this->assertSame(50, FakeTransport::variables($fake->transport->requests()[0])['input']['limit']);

        $before = count($fake->transport->requests());
        $this->assertJumboError(Reason::InvalidArgument, static fn (): RecipePage => $fake->client()->recipes()->search('pasta', 0, 51));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): RecipePage => $fake->client()->recipes()->search('', 0, 5));
        $this->assertCount($before, $fake->transport->requests());
    }

    public function test_a_recipe_maps_ingredients_with_and_without_products(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::RECIPE, GoldenCases::response('recipe-detail.json'));

        $recipe = $fake->client()->recipes()->get('1001408', 4);

        $this->assertSame(['id' => '1001408', 'portions' => 4], FakeTransport::variables($fake->transport->requests()[0]));
        $this->assertSame('Pasta met Coquilles', $recipe->title);
        $this->assertSame(4, $recipe->numberOfPersons);
        $this->assertCount(2, $recipe->steps);
        $this->assertSame('83575ZK', $recipe->ingredients[0]->product?->sku);
        $this->assertSame(249, $recipe->ingredients[0]->product->priceCents);
        $this->assertNull($recipe->ingredients[1]->product);
    }

    public function test_the_portions_variable_is_omitted_when_not_given(): void
    {
        $fake = new FakeJumbo;
        $fake->seedRecipe(RecipeFactory::detail());

        $fake->client()->recipes()->get('1001408');

        $this->assertSame(['id' => '1001408'], FakeTransport::variables($fake->transport->requests()[0]));
    }

    public function test_an_unknown_recipe_is_not_found_and_arguments_are_validated(): void
    {
        $fake = new FakeJumbo;
        $fake->transport->on(FakeJumbo::RECIPE, GoldenCases::response('recipe-null.json'));

        $exception = $this->assertJumboError(Reason::NotFound, static fn (): Recipe => $fake->client()->recipes()->get('1'));
        $this->assertSame('Recipe not found.', $exception->getMessage());

        $before = count($fake->transport->requests());
        $this->assertJumboError(Reason::InvalidArgument, static fn (): Recipe => $fake->client()->recipes()->get('x y'));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): Recipe => $fake->client()->recipes()->get('1', 0));
        $this->assertCount($before, $fake->transport->requests());

        $fake->transport->on(FakeJumbo::RECIPE, Response::json(['data' => []]));
        $this->assertJumboError(Reason::InvalidResponse, static fn (): Recipe => $fake->client()->recipes()->get('1'));
    }
}
