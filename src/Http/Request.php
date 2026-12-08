<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Http;

/**
 * One HTTP exchange. Debug output shows only the method and URL.
 */
final readonly class Request
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $headers = [],
        public int $timeout = 20,
        public int $connectTimeout = 5,
        public string $body = '',
    ) {}

    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['method' => $this->method, 'url' => $this->url];
    }
}
