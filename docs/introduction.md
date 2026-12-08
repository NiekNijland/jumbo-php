---
title: Introduction
weight: 1
---

> **For personal use only.** Jumbo's terms of use restrict automated access to its website and apps. This is an unofficial hobby client for personal, low-volume use. It is anonymous, never logs in, never touches the mobile app API and never works around bot protection. It is not affiliated with Jumbo Supermarkten. You are responsible for following Jumbo's terms.

Unofficial, anonymous, read-only PHP client for the GraphQL endpoint behind `jumbo.com`.

- Searches products (keyword, optional sort and promotion filter), reads product detail (ingredients, allergens, nutrition table, images, manufacturer, quantity limits), batches up to 50 products by sku and suggests search keywords.
- Reads the category tree and the products of a category, the curated promotion tab and promotion detail, stores with opening hours (nearby search and one store) and recipes (search and detail, with ingredients mapped to purchasable products).
- Stays anonymous and read-only: no login, no basket, no list, no checkout, no personal prices, no writes. One POST endpoint with fixed query documents.
- Retries reads in a bounded way, spaces requests, and reports a block or bot challenge instead of working around it ([Resilience](resilience.md)).
- Pluggable HTTP transport and clock, so tests never need the network ([Testing](testing.md)).

```php
use NiekNijland\Jumbo\Jumbo;

$jumbo = new Jumbo;
echo $jumbo->products()->get('771364CAN')->title;
```

This is the PHP member of a family of packages that share one behaviour (the Jumbo spec). Field names, error reasons, validation bounds and the `golden/` files are identical; idioms differ.

## User-Agent

Jumbo's edge resets connections whose `User-Agent` is a default or generic one (such as `curl/` or `python-requests/`), and also ones that contain a URL (for example `my-app/1.0 (+https://example.com)`). The default is `jumbo-php/0.1.0 (read-only)`, which is honest and descriptive and is answered normally. If you set your own `userAgent`, keep it short, say what your application is and avoid a URL.

## Idioms and deviations from the shared specification

| Specification | PHP |
|---|---|
| `Transport` and clock | `TransportInterface` and `ClockInterface` (the `*Interface` suffix of the house style) |
| Error `reason` string | `JumboException::$reason` is the `Reason` enum; `$reason->value` is the snake_case string |
| `invalid_argument` | `JumboException` with `Reason::InvalidArgument`, not PHP's `InvalidArgumentException` |
| Config names in snake_case | Named constructor arguments in camelCase: `userAgent`, `clientName`, `clientVersion`, `timeout`, `connectTimeout`, `readAttempts`, `requestInterval`, `baseUrl` |
| Prices | Integer cents (`priceCents`) |
| Search arguments | A validated `SearchOptions` value object |

## Not supported on purpose

Login of any kind, basket, lists, checkout, orders, personal offers, the mobile app API, introspection, and any endpoint that is not listed in [Usage](usage.md).
