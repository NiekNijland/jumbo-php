# Jumbo PHP

[![Tests](https://img.shields.io/github/actions/workflow/status/nieknijland/jumbo-php/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/nieknijland/jumbo-php/actions/workflows/run-tests.yml)

> **For personal use only.** Jumbo's terms of use restrict automated access to its website and apps. This package is an unofficial hobby client for personal, low-volume use. It reads anonymously, never logs in, never touches the mobile app API and never works around bot protection: a block is reported and stops you. It is not for commercial use, bulk collection or republishing data. You are responsible for how you use it and for following Jumbo's terms. It is not affiliated with, endorsed by or sponsored by Jumbo Supermarkten.

Unofficial, anonymous, read-only PHP client for the GraphQL endpoint behind `jumbo.com`: product search and details, the category tree, the curated promotion tab, stores with opening hours and recipes. Framework-agnostic: Guzzle for HTTP behind an injectable transport, injectable clock.

The endpoint is public but undocumented and can change or disappear without notice.

Requires PHP 8.4+ with `ext-json` and `ext-mbstring`.

## Installation

The package is installed from GitHub (it is not published on Packagist):

```bash
composer config repositories.jumbo-php vcs https://github.com/nieknijland/jumbo-php
composer require nieknijland/jumbo-php:^0.1
```

## Quick start

```php
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Jumbo;

$jumbo = new Jumbo;

$page = $jumbo->products()->search(new SearchOptions('melk', limit: 5));
foreach ($page->products as $product) {
    printf("%s: %.2f EUR\n", $product->title, ($product->promoPriceCents ?? $product->priceCents) / 100);
}

$product = $jumbo->products()->get('771364CAN');         // detail: ingredients, allergens, nutrition
$stores = $jumbo->stores()->near(52.0919, 5.1229);       // nearest stores, hours in Europe/Amsterdam time
$recipe = $jumbo->recipes()->get('1001408', 4);          // rescaled to four persons
```

## What it can do

| Accessor | Methods |
|---|---|
| `products()` | `search(SearchOptions)`, `iterate(SearchOptions, $maxPages = 5)`, `get($sku)`, `many($skus)` (1 to 50), `suggest($terms)` |
| `categories()` | `tree($depth = 2)`, `products($categoryId, $offset, $limit)` |
| `promotions()` | `current()` (the curated "actieprijs" tab), `get($id)` |
| `stores()` | `near($latitude, $longitude, $page = 0)` (ten per page), `get($storeId)` |
| `recipes()` | `search($query, $offset, $limit)`, `get($id, $portions = null)` |

Results are typed read-only objects that serialise to JSON in a stable key order. Prices are integer cents, ids are strings.

## Limits you should know

- Anonymous only: there is no basket, no shopping list, no checkout, no order history, no personal prices and no login. The mobile app API is never used.
- The promotion tab is a curated selection, not the complete promo catalogue. Use `search()` with `onlyPromotions: true` to find promoted products.
- `limit` is soft upstream (a page can hold a few more products) and capped at 100 by this client. Pages are small on purpose.
- Opening hours come as real UTC from Jumbo. The client adds Europe/Amsterdam local times next to them.
- Jumbo's edge may reject non-Dutch networks and generic user agents; the client sends an honest, descriptive one without a URL (the edge resets user agents that contain a URL).

See [Data sources](docs/data-sources.md).

## Safety notes

- Everything is anonymous and read-only: one POST endpoint, `/api/graphql`, with fixed query documents. No cookie, no login, no write, no arbitrary URL fetch.
- A 403 or a challenge fails with `access_denied` and is never retried. Requests are spaced (default 300 ms) and use an honest `User-Agent` and Apollo client name that identify this package. Browser-like user agents and the client names of Jumbo's own apps are refused by `Config`.
- Upstream error messages and stack traces are never surfaced; only a well-formed GraphQL error code is.
- Run `composer test-live` only deliberately: it makes about 20 real requests, spaced out.

## Errors

Every failure is a `JumboException` with a `reason` (`Reason` enum), a safe `message`, optional `status` and optional `retryAfter` in seconds:

```php
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;

try {
    $jumbo->products()->get('0000000XX');
} catch (JumboException $e) {
    match ($e->reason) {
        Reason::NotFound => print "No such product\n",
        Reason::RateLimited => print "Retry in {$e->retryAfter} seconds\n",
        default => print $e->reason->value.': '.$e->getMessage()."\n",
    };
}
```

## Testing your code

`Testing\FakeJumbo` wires a real client to a scripted transport and a clock that records sleeps:

```php
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\ProductFactory;

$fake = new FakeJumbo;
$fake->seedSearch([ProductFactory::card('771364CAN', 'Jumbo Halfvolle Melk 2 L', 199)]);

$page = $fake->client()->products()->search(new SearchOptions('melk'));
```

See [Testing](docs/testing.md).

## Documentation

[Introduction](docs/introduction.md), [Installation and setup](docs/installation-and-setup.md), [Usage](docs/usage.md), [Data sources](docs/data-sources.md), [Resilience](docs/resilience.md), [Testing](docs/testing.md), [Changelog](docs/changelog.md).

## Development

```bash
composer test              # Unit tests
composer test-coverage     # Unit tests with coverage (pcov or xdebug)
composer test-live         # Opt-in live tests (public data only)
composer analyse           # PHPStan level 8 + strict rules
composer format            # Laravel Pint
composer rector            # Rector
composer codestyle         # Rector + Pint + PHPStan
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security

Please see [SECURITY](SECURITY.md) for how to report vulnerabilities.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
