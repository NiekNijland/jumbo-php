<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo;

use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Http\TransportInterface;
use NiekNijland\Jumbo\Support\ClockInterface;

/**
 * Client configuration. Invalid values fail at construction with reason `configuration`.
 *
 * The user agent and the Apollo client name identify this client honestly. Browser-like user agents and the client
 * names of Jumbo's own apps are rejected: impersonation is not supported.
 */
final readonly class Config
{
    public const string VERSION = '0.1.0';

    public const string DEFAULT_USER_AGENT = 'jumbo-php/'.self::VERSION.' (read-only)';

    public const string DEFAULT_CLIENT_NAME = 'jumbo-php';

    public const string DEFAULT_BASE_URL = 'https://www.jumbo.com';

    /** Read attempts, clamped to 1-3. */
    public int $readAttempts;

    public string $baseUrl;

    /**
     * @param  string  $userAgent  Sent as User-Agent. Must identify your application (Jumbo's edge resets generic ones).
     * @param  string  $clientName  Sent as apollographql-client-name.
     * @param  string  $clientVersion  Sent as apollographql-client-version.
     * @param  int  $timeout  Seconds for a whole request.
     * @param  int  $connectTimeout  Seconds to connect.
     * @param  int  $requestInterval  Minimum spacing between two requests of one client in milliseconds, 0 disables it.
     * @param  string  $baseUrl  Origin of the GraphQL endpoint; only /api/graphql is ever requested. Override for tests.
     */
    public function __construct(
        public string $userAgent = self::DEFAULT_USER_AGENT,
        public string $clientName = self::DEFAULT_CLIENT_NAME,
        public string $clientVersion = self::VERSION,
        public int $timeout = 20,
        public int $connectTimeout = 5,
        int $readAttempts = 2,
        public int $requestInterval = 300,
        string $baseUrl = self::DEFAULT_BASE_URL,
        public ?TransportInterface $transport = null,
        public ?ClockInterface $clock = null,
    ) {
        if ($userAgent === '' || $this->hasControlCharacters($userAgent)) {
            throw JumboException::configuration('The user agent must be a non-empty single line.');
        }

        if (preg_match('~AppleWebKit|Chrome/|Safari/|Firefox/|Gecko/|Edg/~i', $userAgent) === 1) {
            throw JumboException::configuration('The user agent must identify your application; impersonating a browser is not supported.');
        }

        if (preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $clientName) !== 1) {
            throw JumboException::configuration('The client name must be 1 to 64 letters, digits, dots, underscores or hyphens.');
        }

        if (preg_match('/^jumbo_/i', $clientName) === 1) {
            throw JumboException::configuration('The client name must be your own; impersonating Jumbo clients is not supported.');
        }

        if (preg_match('/^[A-Za-z0-9._+-]{1,64}$/D', $clientVersion) !== 1) {
            throw JumboException::configuration('The client version must be 1 to 64 letters, digits, dots, underscores, plus signs or hyphens.');
        }

        if ($timeout < 1 || $connectTimeout < 1) {
            throw JumboException::configuration('Timeouts must be at least one second.');
        }

        if ($requestInterval < 0 || $requestInterval > 60_000) {
            throw JumboException::configuration('The request interval must be between 0 and 60000 milliseconds.');
        }

        $this->readAttempts = max(1, min(3, $readAttempts));
        $this->baseUrl = $this->normaliseBaseUrl($baseUrl);
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'userAgent' => $this->userAgent,
            'clientName' => $this->clientName,
            'clientVersion' => $this->clientVersion,
            'timeout' => $this->timeout,
            'connectTimeout' => $this->connectTimeout,
            'readAttempts' => $this->readAttempts,
            'requestInterval' => $this->requestInterval,
            'baseUrl' => $this->baseUrl,
        ];
    }

    private function normaliseBaseUrl(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);

        if ($parts === false
            || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || $this->hasControlCharacters($baseUrl)
            || str_contains($baseUrl, ' ')) {
            throw JumboException::configuration('The base URL must be an http(s) URL without credentials, query or fragment.');
        }

        return rtrim($baseUrl, '/');
    }

    private function hasControlCharacters(string $value): bool
    {
        return preg_match('/[\x00-\x1f\x7f]/', $value) === 1;
    }
}
