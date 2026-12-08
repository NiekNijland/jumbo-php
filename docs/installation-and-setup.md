---
title: Installation and setup
weight: 2
---

Requires PHP 8.4+ with `ext-json` and `ext-mbstring`. The package is installed from GitHub:

```bash
composer config repositories.jumbo-php vcs https://github.com/nieknijland/jumbo-php
composer require nieknijland/jumbo-php:^0.1
```

Dependency: `guzzlehttp/guzzle` for HTTP. For personal use only, see the notice in the [introduction](introduction.md).

## Building a client

```php
use NiekNijland\Jumbo\Config;
use NiekNijland\Jumbo\Jumbo;

$jumbo = new Jumbo(new Config(
    userAgent: 'my-app/1.0 (read-only)',
    clientName: 'my-app',
    requestInterval: 1000,
));
```

| Option | Default | Meaning |
|---|---|---|
| `userAgent` | `jumbo-php/0.1.0 (read-only)` | `User-Agent` of every request. Keep it honest and descriptive and do not put a URL in it (Jumbo's edge resets those). Browser-like values are refused |
| `clientName` | `jumbo-php` | Sent as `apollographql-client-name`. Names starting with `jumbo_` (Jumbo's own apps) are refused |
| `clientVersion` | the package version | Sent as `apollographql-client-version` |
| `timeout` | `20` | Seconds for a whole request |
| `connectTimeout` | `5` | Seconds to connect |
| `readAttempts` | `2` | Attempts for reads, clamped to 1-3 |
| `requestInterval` | `300` | Minimum milliseconds between two requests of one client, 0 disables, at most 60000 |
| `baseUrl` | `https://www.jumbo.com` | Origin of the endpoint, for tests and proxies; http or https, no credentials, query or fragment. Only `/api/graphql` is ever requested |
| `transport` | `GuzzleTransport` | `TransportInterface` |
| `clock` | `SystemClock` | `ClockInterface` (time and sleeping) |

Invalid values fail at construction with `JumboException` reason `configuration`.

Jumbo's edge resets connections that use a default or generic user agent (for example `curl/` or `python-requests/`) and may refuse non-Dutch networks. A `connection` error that persists is most often one of those two.

## HTTP transport

`GuzzleTransport` wraps any Guzzle client (redirects, HTTP errors and cookies are always disabled; responses over 8,000,000 bytes are cut off):

```php
use GuzzleHttp\Client;
use NiekNijland\Jumbo\Http\GuzzleTransport;

new Config(transport: new GuzzleTransport(new Client(['proxy' => 'http://proxy:3128'])));
```

Implement `TransportInterface::send(Request): Response` for another client (for example PSR-18). It must perform exactly one request, not follow redirects or retry, return error statuses as responses, and throw `ConnectionException` (without URLs or secrets in the message) when no response arrived, or `ResponseTooLargeException` above the size limit.
