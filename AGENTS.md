# AGENTS.md

Unofficial, anonymous, read-only PHP client for the GraphQL endpoint behind `jumbo.com`, for personal, low-volume use (Jumbo's terms restrict automated access; the README and docs open with that notice and it must stay there). Framework-agnostic. PHP 8.4+, PSR-4 autoloading, PHPStan level 8 plus strict-rules, Laravel Pint formatting, Rector. No login, no writes, no basket/list/checkout, no mobile app API, no introspection, no arbitrary URL fetch.

The package is the reference implementation of the cross-language Jumbo spec (`ah-mcp/docs/jumbo-spec.md`, including its Clarifications section). Behaviour, wire details, error reasons and `golden/` must stay identical across ports; idioms differ.

## Build & Run Commands

```bash
composer install
composer test              # Unit suite (default, no network)
composer test-coverage     # Unit suite with coverage (needs pcov or xdebug); the gate is 85%
composer test-live         # Opt-in live tests (sets JUMBO_LIVE_TESTS=1), about 20 anonymous reads
composer golden            # Regenerate golden/*.json from the fixtures (intended changes only)
composer format            # Pint
composer analyse           # PHPStan level 8 + strict rules, src/ only
composer rector            # Rector (deadCode, codeQuality, typeDeclarations)
composer codestyle         # Rector + Pint + PHPStan
composer validate --strict
vendor/bin/phpunit tests/Unit/Resource/ProductsTest.php --filter test_search
```

## Project Structure

```
src/
  Jumbo.php                 # Client: products(), categories(), promotions(), stores(), recipes()
  Config.php                # Options and injectables; invalid values fail with reason `configuration`
  Data/                     # Typed read-only values (ProductSummary, Product, Store, Recipe, ...), all JsonSerializable
  Exception/                # JumboException (the only error type) and the Reason enum
  Graphql/                  # Documents: the fixed query documents (single source: ah-mcp/docs/jumbo-graphql-documents.md)
  Http/                     # TransportInterface, GuzzleTransport, HttpClient (the only GraphQL caller: spacing, retries, status and error mapping), RetryAfter
  Resource/                 # Products, Categories, Promotions, Stores, Recipes
  Support/                  # ClockInterface, SystemClock, Json, CanonicalJson, Text, AmsterdamTime (EU DST rule), Input (validation), ProductFields
  Testing/                  # FakeJumbo, FakeTransport, FakeClock, factories (shipped with the package)
tests/
  Fixtures/                 # Real anonymous captures of 2026-12 (never edit or re-record)
  GoldenCases.php           # Produces the golden files through the real client; used by GoldenTest and scripts/generate-golden.php
  Unit/                     # Mirrors src/
  Integration/              # Live tests (opt-in)
golden/                     # Canonical JSON shared byte-for-byte with the other ports
docs/                       # introduction, installation-and-setup, usage, data-sources, resilience, testing, changelog
```

## Code Style Guidelines

- Every PHP file starts with `<?php`, a blank line and `declare(strict_types=1);`.
- Root namespace `NiekNijland\Jumbo\`, tests `NiekNijland\Jumbo\Tests\`. All classes imported with `use`, no inline FQCNs, no aliasing.
- Pint laravel preset: `'a'.$b` concatenation without spaces, `new Foo` without parentheses when there are no arguments, trailing commas, `static fn` for arrow functions that do not use `$this`.
- Native types everywhere; docblocks only for array shapes, generics and `@throws` on interfaces. `readonly` classes for value objects, `final` classes unless an extension point is intended. Interfaces end in `Interface`.
- Only `public` and `private`; no `protected`.
- No suppressions (`@phpstan-ignore`, baseline) without a reason in the same line. No em-dashes anywhere.

## Error Handling

- One error type: `JumboException` with `reason` (`Reason` enum), `message`, optional `status` and optional `retryAfter` (seconds). Invalid caller input is `Reason::InvalidArgument`, raised before any I/O.
- HTTP mapping: 401 `authentication`, 403 `access_denied`, 404 `not_found`, 429 `rate_limited`, other non-2xx and 3xx `upstream`; a 2xx that is not JSON is `access_denied` (challenge). A non-empty GraphQL `errors` array fails the call (`authentication` for UNAUTHENTICATED/UNAUTHORIZED/FORBIDDEN, otherwise `graphql`).
- Messages never contain response bodies, headers, upstream error messages or stack traces, and no previous exception is chained. Parameters that carry upstream data are marked `#[SensitiveParameter]` so traces stay clean. Keep it that way.
- Malformed upstream data is `invalid_response`, never a partial result. An unknown id (`null` upstream) is `not_found`.

## Resilience Rules (do not weaken)

- Reads: up to `readAttempts` (default 2, clamped 1-3). Connection errors retry after `250ms x attempt`; 429/5xx retry only when `Retry-After` is absent or at most 2 seconds, sleeping `Retry-After` (default 1 second). Longer values are returned in the error and never slept.
- 403 and challenges are never retried and never worked around.
- `requestInterval` (default 300 ms, 0 disables) spaces all requests of one client, measured from the end of the previous exchange.
- Time goes through `ClockInterface`; tests use `Testing\FakeClock` and assert exact sleep sequences. Never call `sleep()` directly.
- Redirects are never followed.

## Wire Details

- One endpoint, `POST {baseUrl}/api/graphql`, `Content-Type: application/json`, fixed query documents named `Sdk...`, variables only (nothing interpolated into a document). Empty variables serialise as `{}`.
- Headers: an honest `User-Agent` (default `jumbo-php/0.1.0 (read-only)`; the edge resets user agents that contain a URL), `apollographql-client-name` and `apollographql-client-version`. `Config` refuses browser-like user agents and client names that start with `jumbo_`.
- `iterate()` is capped at 20 pages; `many()` takes 1 to 50 skus; search `limit` is 1 to 100 (recipes 1 to 50). `limit` is soft upstream, so search pages are de-duplicated by sku.
- Store hours are real UTC; local times use the hand-rolled EU summer time rule for Europe/Amsterdam (`Support\AmsterdamTime`), no tz database.

## Serialisation

- `Support\CanonicalJson` is the format of `golden/`: 2-space indent, unescaped slashes and unicode (also U+2028/U+2029), floats keep their zero fraction, trailing newline. Keys are camelCase in declaration order; numbers keep their upstream form.

## Test Conventions

- Extend `PHPUnit\Framework\TestCase`; `test_snake_case` method names; prefer `assertSame`.
- Use `Testing\FakeJumbo` and the `JumboAssertions` trait (`assertJumboError(Reason, callable)`); no Mockery.
- Never run live tests in the default suite. They need `JUMBO_LIVE_TESTS=1`, are anonymous and read-only, and stop on any block or challenge.
- Fixtures in `tests/Fixtures/` are real anonymous captures. Do not edit or re-record them.

## CI

- **Code Style**: Rector -> Pint -> PHPStan (auto-commits formatting fixes).
- **Tests**: PHPUnit unit suite on PHP 8.4 and 8.5, prefer-lowest and prefer-stable, plus the 85% coverage gate.
- **Live Tests**: manual only, anonymous reads only.
- **Release**: a `v*` tag creates a GitHub Release from the matching `CHANGELOG.md` section.
