<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Http;

use NiekNijland\Jumbo\Config;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Support\ClockInterface;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;
use stdClass;

/**
 * The resilience layer around one TransportInterface and the only place that talks GraphQL. Everything is a read:
 * the single endpoint is POST {baseUrl}/api/graphql, requests are spaced, retries are bounded, redirects are never
 * followed, statuses and GraphQL errors are mapped to fixed messages, and a block is reported, never bypassed.
 */
final class HttpClient
{
    public const string PATH = '/api/graphql';

    private ?int $lastExchangeEnd = null;

    public function __construct(
        private readonly TransportInterface $transport,
        private readonly ClockInterface $clock,
        private readonly Config $config,
    ) {}

    /**
     * Runs one query document and returns the `data` object. A non-empty `errors` array fails the whole call.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function query(string $document, array $variables = []): array
    {
        $body = json_encode(
            ['query' => $document, 'variables' => $variables === [] ? new stdClass : $variables],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        return $this->data($this->exchange($body));
    }

    /**
     * One read with spacing and retries. Returns the final response of any status; only a failure to get a response
     * is an exception.
     */
    private function exchange(string $body): Response
    {
        $request = new Request(
            'POST',
            $this->config->baseUrl.self::PATH,
            [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => $this->config->userAgent,
                'apollographql-client-name' => $this->config->clientName,
                'apollographql-client-version' => $this->config->clientVersion,
            ],
            $this->config->timeout,
            $this->config->connectTimeout,
            $body,
        );
        $attempts = $this->config->readAttempts;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $this->pace();

            try {
                $response = $this->transport->send($request);
            } catch (ConnectionException) {
                $this->lastExchangeEnd = $this->clock->nowMilliseconds();

                if ($attempt < $attempts) {
                    $this->clock->sleepMilliseconds(250 * $attempt);

                    continue;
                }

                throw new JumboException(Reason::Connection, 'Cannot reach Jumbo. Check connectivity and the user agent: Jumbo resets clients with a generic user agent and may block non-Dutch networks.');
            } catch (ResponseTooLargeException) {
                $this->lastExchangeEnd = $this->clock->nowMilliseconds();

                throw new JumboException(Reason::InvalidResponse, 'The Jumbo response is too large.');
            }

            $this->lastExchangeEnd = $this->clock->nowMilliseconds();
            $retryAfter = $this->retryAfter($response);

            if (($response->status >= 500 || $response->status === 429) && $attempt < $attempts && ($retryAfter === null || $retryAfter <= 2)) {
                $this->clock->sleepMilliseconds(($retryAfter ?? 1) * 1000);

                continue;
            }

            return $response;
        }

        throw JumboException::malformed();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(#[SensitiveParameter] Response $response): array
    {
        $status = $response->status;
        $isJson = str_contains(strtolower($response->header('content-type')), 'json');

        if ($status === 400 && $isJson) {
            $this->assertSize($response);
            $this->failOnErrors($response, $response->decoded());
        }

        if (! $response->successful()) {
            throw $this->failure($response);
        }

        if (! $isJson) {
            throw JumboException::accessDenied($status);
        }

        $this->assertSize($response);
        $decoded = $response->decoded();

        if ($decoded === null) {
            throw new JumboException(Reason::InvalidResponse, 'Jumbo returned a non-JSON response.', $status);
        }

        $this->failOnErrors($response, $decoded);

        return Json::object(Json::object($decoded)['data'] ?? null);
    }

    /**
     * Throws the mapped error when the decoded body carries a non-empty `errors` array. Upstream messages, paths and
     * stack traces are dropped; only an extension code of capital letters and underscores is carried over.
     */
    private function failOnErrors(Response $response, #[SensitiveParameter] mixed $decoded): void
    {
        $errors = $decoded instanceof stdClass ? [] : (is_array($decoded) ? ($decoded['errors'] ?? null) : null);

        if (! is_array($errors) || $errors === []) {
            return;
        }

        $codes = [];
        foreach ($errors as $error) {
            $extensions = is_array($error) ? ($error['extensions'] ?? null) : null;
            $code = is_array($extensions) ? ($extensions['code'] ?? null) : null;

            if (is_string($code) && preg_match('/^[A-Z_]{1,64}$/D', $code) === 1) {
                $codes[] = $code;
            }
        }

        $authentication = array_values(array_intersect($codes, ['UNAUTHENTICATED', 'UNAUTHORIZED', 'FORBIDDEN']));

        throw JumboException::graphql($authentication[0] ?? $codes[0] ?? null, $authentication !== [], $response->status);
    }

    private function failure(Response $response): JumboException
    {
        $status = $response->status;
        $retryAfter = $this->retryAfter($response);

        if ($status >= 300 && $status < 400) {
            return new JumboException(Reason::Upstream, 'Jumbo redirected the request. Redirects are not followed.', $status);
        }

        return match ($status) {
            401 => new JumboException(Reason::Authentication, 'Jumbo rejected the request as unauthenticated (HTTP 401).', 401),
            403 => JumboException::accessDenied(403),
            404 => JumboException::notFound('Jumbo request failed (HTTP 404).', 404),
            429 => new JumboException(Reason::RateLimited, 'Jumbo request failed (HTTP 429).', 429, $retryAfter),
            default => new JumboException(Reason::Upstream, 'Jumbo request failed (HTTP '.$status.').', $status, $retryAfter),
        };
    }

    private function assertSize(Response $response): void
    {
        if (strlen($response->body) > Response::MAX_BODY_BYTES) {
            throw new JumboException(Reason::InvalidResponse, 'The Jumbo response is too large.', $response->status);
        }
    }

    private function retryAfter(Response $response): ?int
    {
        $header = $response->header('retry-after');

        return $header === '' ? null : RetryAfter::parse($header, $this->clock->now());
    }

    private function pace(): void
    {
        $interval = $this->config->requestInterval;

        if ($interval <= 0 || $this->lastExchangeEnd === null) {
            return;
        }

        $wait = $interval - ($this->clock->nowMilliseconds() - $this->lastExchangeEnd);

        if ($wait > 0) {
            $this->clock->sleepMilliseconds($wait);
        }
    }
}
