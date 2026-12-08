<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Testing;

use LogicException;
use NiekNijland\Jumbo\Data\Product;
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Data\Store;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\ConnectionException;
use NiekNijland\Jumbo\Http\Request;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeClock;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\FakeTransport;
use NiekNijland\Jumbo\Testing\ProductFactory;
use NiekNijland\Jumbo\Testing\RecipeFactory;
use NiekNijland\Jumbo\Testing\StoreFactory;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\TestCase;

final class FakeJumboTest extends TestCase
{
    use JumboAssertions;

    public function test_every_seed_helper_feeds_its_resource(): void
    {
        $fake = new FakeJumbo(options: ['requestInterval' => 0]);
        $client = $fake->client();

        $fake->seedSearch([ProductFactory::card('1AB')], 40);
        $this->assertSame(40, $client->products()->search(new SearchOptions('x'))->count);

        $fake->seedSuggestions(['melk', 'melkpoeder']);
        $this->assertSame('melkpoeder', $client->products()->suggest('mel')[1]->query);

        $fake->seedProduct(ProductFactory::detail('1AB', 'Melk'));
        $this->assertSame('Melk', $client->products()->get('1AB')->title);

        $fake->seedProduct(null);
        $this->assertJumboError(Reason::NotFound, static fn (): Product => $client->products()->get('1AB'));

        $fake->seedProducts([ProductFactory::card('2AB')]);
        $this->assertSame('2AB', $client->products()->many(['2AB'])[0]->sku);

        $fake->seedCategories([['name' => 'Zuivel', 'seoURL' => '/producten/zuivel/', 'children' => []]]);
        $tree = $client->categories()->tree();
        $this->assertSame('Zuivel', $tree[0]->name);
        $this->assertSame('/producten/zuivel/', $tree[0]->path);
    }

    public function test_the_store_and_recipe_seeds_work_and_null_is_not_found(): void
    {
        $fake = new FakeJumbo;
        $client = $fake->client();

        $fake->seedStores([StoreFactory::item()], 25, 3, 1);
        $page = $client->stores()->near(52.0, 5.0, 1);
        $this->assertSame([25, 3, 1], [$page->totalCount, $page->totalPages, $page->page]);

        $fake->seedStore(null);
        $this->assertJumboError(Reason::NotFound, static fn (): Store => $client->stores()->get('1'));

        $fake->seedRecipes([RecipeFactory::summary()], 12, 10);
        $recipes = $client->recipes()->search('x');
        $this->assertSame([12, 10], [$recipes->count, $recipes->offset]);
    }

    public function test_a_seeded_graphql_error_surfaces_only_the_code(): void
    {
        $fake = new FakeJumbo;
        $fake->seedGraphqlError(FakeJumbo::PRODUCT, 'UNAUTHENTICATED');

        $exception = $this->assertJumboError(Reason::Authentication, static fn (): Product => $fake->client()->products()->get('1AB'));

        $this->assertStringNotContainsString('internal detail', $exception->getMessage());
        $this->assertStringNotContainsString('internal detail', print_r($exception, true));
    }

    public function test_an_unscripted_request_fails_loudly_instead_of_reaching_the_network(): void
    {
        $fake = new FakeJumbo;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('FakeTransport has no response for POST SdkProduct.');

        $fake->client()->products()->get('1AB');
    }

    public function test_the_transport_prefers_operation_routes_then_the_global_queue_and_supports_closures(): void
    {
        $fake = new FakeJumbo(options: ['requestInterval' => 0]);
        $fake->transport->queue(Response::json(['data' => ['product' => null]]));
        $fake->transport->on(FakeJumbo::PRODUCT, static fn (Request $request): Response => Response::json(['data' => ['product' => ['sku' => FakeTransport::variables($request)['sku'], 'title' => 'Via closure']]]));

        $this->assertSame('Via closure', $fake->client()->products()->get('1AB')->title);
        $this->assertJumboError(Reason::NotFound, static fn (): Product => $fake->client()->products()->get('2AB'));
        $this->assertCount(2, $fake->transport->requestsFor(FakeJumbo::PRODUCT));
        $this->assertCount(2, $fake->transport->requests());
        $this->assertSame([], $fake->transport->requestsFor('SdkRecipe'));
    }

    public function test_transport_failures_can_be_scripted(): void
    {
        $fake = new FakeJumbo(options: ['readAttempts' => 1]);
        $fake->transport->on(FakeJumbo::PRODUCT, new ConnectionException('boom'));

        $this->assertJumboError(Reason::Connection, static fn (): Product => $fake->client()->products()->get('1AB'));
    }

    public function test_helpers_tolerate_non_json_bodies(): void
    {
        $request = new Request('POST', 'https://www.jumbo.com/api/graphql', body: 'not json');

        $this->assertSame('', FakeTransport::operation($request));
        $this->assertSame([], FakeTransport::variables($request));
        $this->assertSame([], FakeTransport::payload(new Request('POST', 'https://www.jumbo.com/api/graphql', body: '[1,2]')));
    }

    public function test_the_fake_clock_records_sleeps_and_advances_time(): void
    {
        $clock = new FakeClock(100);

        $clock->sleepMilliseconds(250);
        $clock->advanceMilliseconds(750);

        $this->assertSame([250], $clock->sleeps());
        $this->assertSame(101_000, $clock->nowMilliseconds());
        $this->assertSame(101, $clock->now());

        $clock->setNow(5);
        $this->assertSame(5, $clock->now());
    }
}
