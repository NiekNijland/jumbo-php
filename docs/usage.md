---
title: Usage
weight: 3
---

Prices are integer cents, ids are strings, and optional values are `null` when upstream sends nothing usable. Every call validates its arguments before any request and fails with `JumboException` (`invalid_argument`).

## Products

```php
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Data\Sort;

$page = $jumbo->products()->search(new SearchOptions('melk', offset: 0, limit: 25, sort: Sort::PriceAsc, onlyPromotions: false));
$page->products;        // list<ProductSummary>, de-duplicated by sku
$page->count;           // total number of matches
$page->hasNextPage();

foreach ($jumbo->products()->iterate(new SearchOptions('melk'), maxPages: 3) as $product) {
    // a lazy Generator; at most 20 pages, whatever you pass
}

$product = $jumbo->products()->get('771364CAN');    // Product: ean, categories, ingredients, allergens, nutrition, images, ...
$products = $jumbo->products()->many(['771364CAN', '778088ZK']);   // 1 to 50 distinct skus; unknown skus are dropped
$suggestions = $jumbo->products()->suggest('mel');  // list<Suggestion>
```

- `SearchOptions` validates at construction: the query is trimmed, not blank and at most 200 characters, `offset` is 0 or more and `limit` is 1 to 100. `limit` is soft upstream: a page can hold a few more products.
- Sorts: `PriceAsc`, `PriceDesc`, `PricePerUnitAsc`, `RankA`, `RankB`.
- A sku looks like `771364CAN` (digits followed by 2 to 5 capital letters).
- `get()` of an unknown sku fails with `not_found`.

## Categories

```php
$tree = $jumbo->categories()->tree(depth: 2);                       // list<CategoryNode>, depth 1 to 4
$page = $jumbo->categories()->products('1460967906576', 0, 25);     // by category id, never by path
```

The tree carries names and paths but no ids. Take category ids from `Product::$categories` (`ProductCategory` has `id`, `name` and `path`).

## Promotions

```php
$periods = $jumbo->promotions()->current();             // list<PromotionPeriod> of the "actieprijs" tab, with promotion summaries
$promotion = $jumbo->promotions()->get('3022915');      // Promotion: dates, tags and the covered skus
```

The tab is a curated selection. Resolve the skus of a promotion with `products()->many()`.

## Stores

```php
$page = $jumbo->stores()->near(52.0919, 5.1229);   // ten per page, nearest first; coordinates are sent as strings
$page->stores[0]->openingHours->day('monday');     // DayHours: opensAtUtc, closesAtUtc, opensAt, closesAt
$store = $jumbo->stores()->get('4735');            // adds phone and facilities
```

Jumbo sends hours as real UTC. `opensAtUtc`/`closesAtUtc` are those values as `HH:MM`; `opensAt`/`closesAt` are the Europe/Amsterdam local times for the next occurrence of that weekday on or after the current date, using the European summer time rule and the injected clock. `exceptions` lists special days (holidays) as UTC timestamps. A store id is not unique per address: a store and its online fulfilment node can share one.

## Recipes

```php
$page = $jumbo->recipes()->search('pasta', offset: 0, limit: 10);    // limit 1 to 50
$recipe = $jumbo->recipes()->get('1001408', portions: 4);            // ingredients carry a purchasable product (or null)
```

## Serialising

Every result implements `JsonSerializable` with camelCase keys in declaration order. `Support\CanonicalJson::encode($value)` produces the canonical form used by the `golden/` files.
