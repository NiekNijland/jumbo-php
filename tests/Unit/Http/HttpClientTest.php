<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Http;

use Closure;
use NiekNijland\Jumbo\Config;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\ConnectionException;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Http\ResponseTooLargeException;
use NiekNijland\Jumbo\Testing\FakeClock;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Testing\FakeTransport;
use NiekNijland\Jumbo\Tests\GoldenCases;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

final class HttpClientTest extends TestCase
{
    use JumboAssertions;

    private const string DOCUMENT = 'query SdkTest { ok }';

    private FakeTransport $transport;

    private FakeClock $clock;

    private function client(int $interval = 300, int $attempts = 2): HttpClient
    {
        $this->transport = new FakeTransport;
        $this->clock = new FakeClock;

        return new HttpClient($this->transport, $this->clock, new Config(readAttempts: $attempts, requestInterval: $interval));
    }

    private function ok(): Response
    {
        return Response::json(['data' => ['ok' => true]]);
    }

    public function test_requests_are_graphql_posts_with_honest_headers_and_no_cookies(): void
    {
        $http = $this->client();
        $this->transport->queue($this->ok());

        $data = $http->query(self::DOCUMENT, ['sku' => 'x']);

        $this->assertSame(['ok' => true], $data);
        $request = $this->transport->requests()[0];
        $this->assertSame('POST', $request->method);
        $this->assertSame('https://www.jumbo.com/api/graphql', $request->url);
        $this->assertSame(
            [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'jumbo-php/0.1.0 (read-only)',
                'apollographql-client-name' => 'jumbo-php',
                'apollographql-client-version' => '0.1.0',
            ],
            $request->headers,
        );
        $this->assertSame('{"query":"query SdkTest { ok }","variables":{"sku":"x"}}', $request->body);
        $this->assertSame(20, $request->timeout);
        $this->assertSame(5, $request->connectTimeout);
    }

    public function test_empty_variables_serialise_as_an_object(): void
    {
        $http = $this->client();
        $this->transport->queue($this->ok());

        $http->query(self::DOCUMENT);

        $this->assertSame('{"query":"query SdkTest { ok }","variables":{}}', $this->transport->requests()[0]->body);
    }

    public function test_slashes_and_unicode_in_variables_are_not_escaped(): void
    {
        $http = $this->client();
        $this->transport->queue($this->ok());

        $http->query(self::DOCUMENT, ['q' => 'crème/brûlée']);

        $this->assertStringContainsString('"q":"crème/brûlée"', $this->transport->requests()[0]->body);
    }

    public function test_configured_identification_timeouts_and_base_url_are_used(): void
    {
        $this->transport = new FakeTransport;
        $this->transport->queue($this->ok());
        $config = new Config(userAgent: 'my-app/2 (+https://example.com)', clientName: 'my-app', clientVersion: '2.0', timeout: 9, connectTimeout: 2, baseUrl: 'http://localhost:8080/');

        (new HttpClient($this->transport, new FakeClock, $config))->query(self::DOCUMENT);

        $request = $this->transport->requests()[0];
        $this->assertSame('http://localhost:8080/api/graphql', $request->url);
        $this->assertSame('my-app/2 (+https://example.com)', $request->header('User-Agent'));
        $this->assertSame('my-app', $request->header('apollographql-client-name'));
        $this->assertSame('2.0', $request->header('apollographql-client-version'));
        $this->assertSame(9, $request->timeout);
        $this->assertSame(2, $request->connectTimeout);
    }

    public function test_requests_are_spaced_with_the_exact_sleep_sequence(): void
    {
        $http = $this->client();
        $this->transport->queue($this->ok(), $this->ok(), $this->ok());

        $http->query(self::DOCUMENT);
        $http->query(self::DOCUMENT);
        $http->query(self::DOCUMENT);

        $this->assertSame([300, 300], $this->clock->sleeps());
    }

    public function test_spacing_is_measured_from_the_end_of_the_previous_exchange(): void
    {
        $http = $this->client();
        $this->transport->queue($this->ok(), $this->ok(), $this->ok());

        $http->query(self::DOCUMENT);
        $this->clock->advanceMilliseconds(120);
        $http->query(self::DOCUMENT);
        $this->clock->advanceMilliseconds(400);
        $http->query(self::DOCUMENT);

        $this->assertSame([180], $this->clock->sleeps());
    }

    public function test_spacing_can_be_disabled(): void
    {
        $http = $this->client(interval: 0);
        $this->transport->queue($this->ok(), $this->ok());

        $http->query(self::DOCUMENT);
        $http->query(self::DOCUMENT);

        $this->assertSame([], $this->clock->sleeps());
    }

    public function test_a_connection_error_is_retried_after_250_ms_times_the_attempt_and_then_spacing(): void
    {
        $http = $this->client();
        $this->transport->queue(new ConnectionException, $this->ok());

        $this->assertSame(['ok' => true], $http->query(self::DOCUMENT));
        $this->assertSame([250, 50], $this->clock->sleeps());
        $this->assertCount(2, $this->transport->requests());
    }

    public function test_connection_errors_exhaust_the_attempts_with_a_fixed_message(): void
    {
        $http = $this->client(attempts: 3);
        $this->transport->queue(new ConnectionException('secret detail'), new ConnectionException, new ConnectionException);

        $exception = $this->assertJumboError(Reason::Connection, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Cannot reach Jumbo. Check connectivity and the user agent: Jumbo resets clients with a generic user agent and may block non-Dutch networks.', $exception->getMessage());
        $this->assertNull($exception->status);
        $this->assertSame([250, 50, 500], $this->clock->sleeps());
        $this->assertCount(3, $this->transport->requests());
        $this->assertNotInstanceOf(Throwable::class, $exception->getPrevious());
    }

    public function test_server_errors_are_retried_once_by_default_sleeping_one_second(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(503), $this->ok());

        $this->assertSame(['ok' => true], $http->query(self::DOCUMENT));
        $this->assertSame([1000], $this->clock->sleeps());
    }

    public function test_a_short_retry_after_is_slept_and_a_long_one_is_returned_not_slept(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(429, '', ['Retry-After' => '2']), $this->ok());
        $http->query(self::DOCUMENT);
        $this->assertSame([2000], $this->clock->sleeps());

        $http = $this->client();
        $this->transport->queue(new Response(429, '', ['Retry-After' => '3']));
        $exception = $this->assertJumboError(Reason::RateLimited, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame(3, $exception->retryAfter);
        $this->assertSame(429, $exception->status);
        $this->assertSame('Jumbo request failed (HTTP 429).', $exception->getMessage());
        $this->assertSame([], $this->clock->sleeps());
        $this->assertCount(1, $this->transport->requests());
    }

    public function test_an_http_date_retry_after_is_measured_against_the_clock(): void
    {
        $http = $this->client();
        $date = gmdate('D, d M Y H:i:s \G\M\T', $this->clock->now() + 2);
        $this->transport->queue(new Response(503, '', ['Retry-After' => $date]), $this->ok());

        $http->query(self::DOCUMENT);

        $this->assertSame([2000], $this->clock->sleeps());
    }

    public function test_server_errors_after_the_last_attempt_are_upstream_errors(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(502), new Response(502));

        $exception = $this->assertJumboError(Reason::Upstream, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo request failed (HTTP 502).', $exception->getMessage());
        $this->assertSame(502, $exception->status);
        $this->assertCount(2, $this->transport->requests());
    }

    public function test_a_single_attempt_is_made_when_read_attempts_is_one(): void
    {
        $http = $this->client(attempts: 1);
        $this->transport->queue(new Response(500));

        $this->assertJumboError(Reason::Upstream, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame([], $this->clock->sleeps());
    }

    public function test_a_403_is_access_denied_and_never_retried(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(403, 'Access Denied'), $this->ok());

        $exception = $this->assertJumboError(Reason::AccessDenied, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo denied the request (HTTP 403). Bypassing bot protection is not supported.', $exception->getMessage());
        $this->assertSame(403, $exception->status);
        $this->assertCount(1, $this->transport->requests());
        $this->assertSame([], $this->clock->sleeps());
    }

    /**
     * @return iterable<string, array{0: int, 1: Reason, 2: string}>
     */
    public static function statuses(): iterable
    {
        yield '401' => [401, Reason::Authentication, 'Jumbo rejected the request as unauthenticated (HTTP 401).'];
        yield '404' => [404, Reason::NotFound, 'Jumbo request failed (HTTP 404).'];
        yield '400 without errors' => [400, Reason::Upstream, 'Jumbo request failed (HTTP 400).'];
        yield '418' => [418, Reason::Upstream, 'Jumbo request failed (HTTP 418).'];
        yield '301' => [301, Reason::Upstream, 'Jumbo redirected the request. Redirects are not followed.'];
        yield '307' => [307, Reason::Upstream, 'Jumbo redirected the request. Redirects are not followed.'];
    }

    #[DataProvider('statuses')]
    public function test_status_mapping_never_retries_or_follows(int $status, Reason $reason, string $message): void
    {
        $http = $this->client();
        $this->transport->queue(new Response($status, 'upstream body text', ['location' => 'https://elsewhere.example/', 'content-type' => 'text/html']), $this->ok());

        $exception = $this->assertJumboError($reason, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame($message, $exception->getMessage());
        $this->assertSame($status, $exception->status);
        $this->assertCount(1, $this->transport->requests());
        $this->assertStringNotContainsString('upstream body text', (string) $exception);
    }

    public function test_a_success_that_is_not_json_is_a_challenge_or_unexpected_content(): void
    {
        $http = $this->client();
        $this->transport->queue(Response::html('<html><title>Just a moment...</title></html>'), $this->ok());

        $exception = $this->assertJumboError(Reason::AccessDenied, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo returned a challenge or unexpected content (HTTP 200). Bypassing bot protection is not supported.', $exception->getMessage());
        $this->assertSame(200, $exception->status);
        $this->assertCount(1, $this->transport->requests());
    }

    public function test_a_missing_content_type_is_unexpected_content(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(200, '{"data":{}}'));

        $this->assertJumboError(Reason::AccessDenied, fn (): array => $http->query(self::DOCUMENT));
    }

    public function test_json_that_does_not_parse_is_invalid_response(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(200, '{broken', ['content-type' => 'application/json']));

        $exception = $this->assertJumboError(Reason::InvalidResponse, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo returned a non-JSON response.', $exception->getMessage());
        $this->assertSame(200, $exception->status);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'a list' => ['[]'];
        yield 'a number' => ['5'];
        yield 'no data' => ['{}'];
        yield 'null data' => ['{"data":null}'];
        yield 'data is a list' => ['{"data":[1]}'];
        yield 'data is a string' => ['{"data":"x"}'];
    }

    #[DataProvider('malformedBodies')]
    public function test_a_body_without_a_data_object_is_invalid_response(string $body): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(200, $body, ['content-type' => 'application/json']));

        $exception = $this->assertJumboError(Reason::InvalidResponse, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo returned an unexpected response shape. The upstream contract may have changed.', $exception->getMessage());
    }

    public function test_an_empty_data_object_is_returned_as_an_empty_array(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(200, '{"data":{}}', ['content-type' => 'application/json']));

        $this->assertSame([], $http->query(self::DOCUMENT));
    }

    public function test_an_oversized_body_is_invalid_response(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(200, str_repeat('a', Response::MAX_BODY_BYTES + 1), ['content-type' => 'application/json']));

        $exception = $this->assertJumboError(Reason::InvalidResponse, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('The Jumbo response is too large.', $exception->getMessage());
        $this->assertSame(200, $exception->status);
    }

    public function test_an_oversized_error_body_is_invalid_response(): void
    {
        $http = $this->client();
        $this->transport->queue(new Response(400, str_repeat('a', Response::MAX_BODY_BYTES + 1), ['content-type' => 'application/json']));

        $this->assertJumboError(Reason::InvalidResponse, fn (): array => $http->query(self::DOCUMENT));
    }

    public function test_a_transfer_stopped_by_the_transport_is_too_large_and_not_retried(): void
    {
        $http = $this->client();
        $this->transport->queue(new ResponseTooLargeException, $this->ok());

        $exception = $this->assertJumboError(Reason::InvalidResponse, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('The Jumbo response is too large.', $exception->getMessage());
        $this->assertCount(1, $this->transport->requests());
    }

    public function test_graphql_errors_fail_the_whole_call_even_with_partial_data(): void
    {
        $http = $this->client();
        $this->transport->queue(Response::json(['data' => ['ok' => true], 'errors' => [['message' => 'boom', 'extensions' => ['code' => 'INTERNAL_SERVER_ERROR']]]]));

        $exception = $this->assertJumboError(Reason::Graphql, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo rejected the GraphQL operation (code INTERNAL_SERVER_ERROR).', $exception->getMessage());
        $this->assertSame(200, $exception->status);
    }

    public function test_an_empty_errors_array_is_not_an_error(): void
    {
        $http = $this->client();
        $this->transport->queue(Response::json(['data' => ['ok' => true], 'errors' => []]));

        $this->assertSame(['ok' => true], $http->query(self::DOCUMENT));
    }

    /**
     * @return iterable<string, array{0: mixed, 1: Reason, 2: string}>
     */
    public static function errorShapes(): iterable
    {
        $graphql = 'Jumbo rejected the GraphQL operation.';

        yield 'no code' => [[['message' => 'x']], Reason::Graphql, $graphql];
        yield 'extensions without code' => [[['message' => 'x', 'extensions' => ['response' => []]]], Reason::Graphql, $graphql];
        yield 'empty extensions object' => [[['extensions' => new stdClass]], Reason::Graphql, $graphql];
        yield 'code is a number' => [[['extensions' => ['code' => 42]]], Reason::Graphql, $graphql];
        yield 'lower case code' => [[['extensions' => ['code' => 'secret-service-name']]], Reason::Graphql, $graphql];
        yield 'code with a message in it' => [[['extensions' => ['code' => 'FAILED: checkout-service at /opt/app']]], Reason::Graphql, $graphql];
        yield 'code too long' => [[['extensions' => ['code' => str_repeat('A', 65)]]], Reason::Graphql, $graphql];
        yield 'errors are strings' => [['boom', 'bang'], Reason::Graphql, $graphql];
        yield 'plain code' => [[['extensions' => ['code' => 'DOWNSTREAM_SERVICE_ERROR']]], Reason::Graphql, 'Jumbo rejected the GraphQL operation (code DOWNSTREAM_SERVICE_ERROR).'];
        yield 'first valid code wins' => [[['extensions' => ['code' => 'bad']], ['extensions' => ['code' => 'FIRST']], ['extensions' => ['code' => 'SECOND']]], Reason::Graphql, 'Jumbo rejected the GraphQL operation (code FIRST).'];
        yield 'unauthenticated' => [[['extensions' => ['code' => 'UNAUTHENTICATED']]], Reason::Authentication, 'Jumbo requires authentication for this operation (code UNAUTHENTICATED).'];
        yield 'unauthorized' => [[['extensions' => ['code' => 'UNAUTHORIZED']]], Reason::Authentication, 'Jumbo requires authentication for this operation (code UNAUTHORIZED).'];
        yield 'forbidden' => [[['extensions' => ['code' => 'FORBIDDEN']]], Reason::Authentication, 'Jumbo requires authentication for this operation (code FORBIDDEN).'];
        yield 'authentication wins over other codes' => [[['extensions' => ['code' => 'OTHER']], ['extensions' => ['code' => 'FORBIDDEN']]], Reason::Authentication, 'Jumbo requires authentication for this operation (code FORBIDDEN).'];
    }

    #[DataProvider('errorShapes')]
    public function test_graphql_error_mapping_uses_fixed_messages(mixed $errors, Reason $reason, string $message): void
    {
        $http = $this->client();
        $this->transport->queue(Response::json(['data' => null, 'errors' => $errors]));

        $exception = $this->assertJumboError($reason, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame($message, $exception->getMessage());
        $this->assertCount(1, $this->transport->requests());
    }

    public function test_a_400_with_a_graphql_errors_body_is_a_graphql_error(): void
    {
        $http = $this->client();
        $this->transport->queue(GoldenCases::response('error-validation-400.json', 400));

        $exception = $this->assertJumboError(Reason::Graphql, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo rejected the GraphQL operation (code VALIDATION_INVALID_TYPE_VARIABLE).', $exception->getMessage());
        $this->assertSame(400, $exception->status);
        $this->assertStringNotContainsString('limit', $exception->getMessage());
    }

    public function test_the_real_error_fixtures_never_leak_upstream_text(): void
    {
        $cases = [
            ['error-unauthenticated.json', 200, Reason::Authentication, 'Jumbo requires authentication for this operation (code UNAUTHENTICATED).'],
            ['error-downstream-200.json', 200, Reason::Graphql, 'Jumbo rejected the GraphQL operation.'],
            ['error-no-client-headers.json', 400, Reason::Graphql, 'Jumbo rejected the GraphQL operation.'],
            ['error-validation-400.json', 400, Reason::Graphql, 'Jumbo rejected the GraphQL operation (code VALIDATION_INVALID_TYPE_VARIABLE).'],
        ];

        foreach ($cases as [$fixture, $status, $reason, $message]) {
            $http = $this->client();
            $this->transport->queue(GoldenCases::response($fixture, $status));

            $exception = $this->assertJumboError($reason, fn (): array => $http->query(self::DOCUMENT));

            $this->assertSame($message, $exception->getMessage(), $fixture);
            $dump = $exception.print_r($exception, true);
            foreach (['checkout-service', 'stacktrace', '/opt/app', 'node_modules', 'product-search', 'Subgraph', 'must not be blank', 'client headers', 'found JSON string'] as $leak) {
                $this->assertStringNotContainsString($leak, $dump, $fixture.' leaks '.$leak);
            }
        }
    }

    public function test_the_401_client_headers_shape_is_an_authentication_error(): void
    {
        $http = $this->client();
        $this->transport->queue(Response::json(['errors' => [['message' => 'No client headers set']]], 401));

        $exception = $this->assertJumboError(Reason::Authentication, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo rejected the request as unauthenticated (HTTP 401).', $exception->getMessage());
        $this->assertStringNotContainsString('client headers', $exception->getMessage());
    }

    public function test_a_server_error_with_an_errors_body_is_an_upstream_error(): void
    {
        $http = $this->client(attempts: 1);
        $this->transport->queue(Response::json(['errors' => [['extensions' => ['code' => 'INTERNAL_SERVER_ERROR']]]], 500));

        $exception = $this->assertJumboError(Reason::Upstream, fn (): array => $http->query(self::DOCUMENT));

        $this->assertSame('Jumbo request failed (HTTP 500).', $exception->getMessage());
    }

    public function test_the_fake_client_keeps_one_clock_for_spacing_and_retries(): void
    {
        $fake = new FakeJumbo(options: ['requestInterval' => 0]);
        $fake->transport->on('SdkSearchSuggestions', new ConnectionException, Response::json(['data' => ['searchSuggestions' => ['keywords' => []]]]));

        $this->assertSame([], $fake->client()->products()->suggest('mel'));
        $this->assertSame([250], $fake->clock->sleeps());
    }

    public function test_a_closure_response_sees_the_request(): void
    {
        $http = $this->client();
        $seen = null;
        $closure = function ($request) use (&$seen): Response {
            $seen = FakeTransport::variables($request);

            return $this->ok();
        };
        $this->transport->queue($closure instanceof Closure ? $closure : $this->ok());

        $http->query(self::DOCUMENT, ['a' => 1]);

        $this->assertSame(['a' => 1], $seen);
    }
}
