---
title: Changelog
weight: 7
---

# Changelog

All notable changes to `jumbo-php` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.1.0 - Unreleased

### Added

- Unofficial, anonymous, read-only client for the GraphQL endpoint behind jumbo.com, for personal use: `products()` (search, lazy paging, detail, batch, suggestions), `categories()` (tree, products of a category), `promotions()` (the curated tab, detail), `stores()` (nearby search, detail, opening hours with Europe/Amsterdam local times) and `recipes()` (search, detail with purchasable ingredient products).
- Honest identification: a `User-Agent` (`jumbo-php/0.1.0 (read-only)`) and Apollo client name that name this package; browser-like user agents and Jumbo's own client names are refused.
- Resilience: bounded read retries, `Retry-After` handling, request spacing (`requestInterval`), no redirects, blocks and challenges are reported and never retried or bypassed.
- A single error type, `JumboException`, with a `Reason`, optional HTTP status and `retryAfter`; upstream messages and stack traces never reach callers.
- Pluggable `TransportInterface` (Guzzle by default) and `ClockInterface`.
- `Testing\FakeJumbo` with a scripted transport, clock and factories.
- Canonical JSON serialisation and `golden/` files shared with the other language ports.
