---
title: Testing
weight: 6
---

## In your application

`Testing\FakeJumbo` builds a real `Jumbo` wired to a scripted transport and a clock that records sleeps, so your code runs through the real validation, mapping and resilience layers without network or sleeping:

```php
use NiekNijland\Jumbo\Http\ConnectionException;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\ProductFactory;
use NiekNijland\Jumbo\Testing\StoreFactory;

$fake = new FakeJumbo;

$fake->seedSearch([ProductFactory::card('771364CAN', 'Jumbo Halfvolle Melk 2 L', 199)], count: 40);
$fake->seedProduct(ProductFactory::detail('771364CAN'));
$fake->seedProduct(null);                                      // the next product request is not_found
$fake->seedStores([StoreFactory::item('8041', 'Jumbo Utrecht')]);
$fake->seedGraphqlError(FakeJumbo::PRODUCT, 'UNAUTHENTICATED');
$fake->transport->on(FakeJumbo::PRODUCT, new ConnectionException, Response::json(['data' => ['product' => null]]));

$client = $fake->client();
// ... exercise your code with $client ...

$fake->transport->requests();   // recorded Request objects (method, url, headers, body)
$fake->clock->sleeps();         // exact sleep durations in milliseconds, nothing is slept
```

All requests go to one endpoint, so scripted answers are routed by operation name (`FakeJumbo::PRODUCT` is `SdkProduct`). Every `seed...` helper has a matching raw factory: `ProductFactory`, `PromotionFactory`, `StoreFactory`, `RecipeFactory`. A request without a scripted answer throws `LogicException` instead of reaching the network. `new FakeJumbo($now, options: [...])` takes the clock start and the `Config` named arguments (for example `requestInterval: 0`).

`FakeTransport` and `FakeClock` also work on their own: pass them as `Config(transport: ..., clock: ...)`.

## This package's tests

```bash
composer test            # Unit suite: no network
composer test-coverage   # needs pcov or xdebug; CI enforces at least 85%
composer test-live       # opt-in live tests
```

The suite covers the transport and its resilience rules (exact sleep sequences, request spacing, long `Retry-After` returned not slept, 403 and challenges never retried, size limit), GraphQL error mapping and redaction, every resource, the DST conversion of opening hours, configuration, the fakes and the golden files.

### Fixtures

`tests/Fixtures/` holds real, anonymous captures of December 2026 (search, product, batch, categories, promotions, stores, recipes and the error bodies), trimmed with `jq` and pretty printed. They are not edited or re-recorded; the unit tests map them through the real client.

### Golden files

`golden/` contains canonical JSON produced from the fixtures through the real client, with the clock fixed at 2026-12-08T12:00:00Z: `product-page.json`, `product.json`, `products-many.json`, `suggestions.json`, `categories-tree.json`, `category-products.json`, `promotions-current.json`, `promotion.json`, `stores-near.json`, `store.json`, `recipes-search.json` and `recipe.json`. Keys are camelCase in declaration order, 2-space indent, UTF-8 with unescaped slashes and unicode, numbers keep their upstream form, trailing newline. `GoldenTest` asserts that the implementation reproduces them byte for byte. The other ports produce the same files; regenerate with `composer golden` only for an intended change.

### Live tests

Live tests are opt-in and never run by default:

```bash
JUMBO_LIVE_TESTS=1 vendor/bin/phpunit --testsuite=Live      # or: composer test-live
```

They are anonymous and read-only, use the default honest `User-Agent` and request spacing with an extra pause after each test, and make about 20 requests: search and suggestions, a product and a batch, an unknown product, the category tree and a category, the promotion tab and a promotion, stores near Utrecht and one store, recipes search and one recipe. If Jumbo blocks a request, the run stops and does not retry.
