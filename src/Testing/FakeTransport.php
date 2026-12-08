<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

use Closure;
use JsonException;
use LogicException;
use NiekNijland\Jumbo\Http\ConnectionException;
use NiekNijland\Jumbo\Http\Request;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Http\ResponseTooLargeException;
use NiekNijland\Jumbo\Http\TransportInterface;
use NiekNijland\Jumbo\Support\Json;

/**
 * Scripted transport: every request goes to the one GraphQL endpoint, so responses are queued per operation name
 * (for example SdkProduct) or globally, and every request is recorded. A request without a scripted response fails
 * loudly instead of reaching the network.
 */
final class FakeTransport implements TransportInterface
{
    /** @var list<Request> */
    private array $requests = [];

    /** @var list<Response|ConnectionException|ResponseTooLargeException|Closure(Request): (Response|ConnectionException|ResponseTooLargeException)> */
    private array $queue = [];

    /** @var array<string, list<Response|ConnectionException|ResponseTooLargeException|Closure(Request): (Response|ConnectionException|ResponseTooLargeException)>> */
    private array $routes = [];

    /**
     * Queues responses for any operation, consumed in order.
     *
     * @param  Response|ConnectionException|ResponseTooLargeException|Closure(Request): (Response|ConnectionException|ResponseTooLargeException)  ...$responses
     */
    public function queue(Response|ConnectionException|ResponseTooLargeException|Closure ...$responses): self
    {
        foreach ($responses as $response) {
            $this->queue[] = $response;
        }

        return $this;
    }

    /**
     * Queues responses for one operation (for example SdkProduct), consumed in order and preferred over queue().
     *
     * @param  Response|ConnectionException|ResponseTooLargeException|Closure(Request): (Response|ConnectionException|ResponseTooLargeException)  ...$responses
     */
    public function on(string $operation, Response|ConnectionException|ResponseTooLargeException|Closure ...$responses): self
    {
        foreach ($responses as $response) {
            $this->routes[$operation][] = $response;
        }

        return $this;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;
        $operation = self::operation($request);

        $next = null;
        if (isset($this->routes[$operation]) && $this->routes[$operation] !== []) {
            $next = array_shift($this->routes[$operation]);
        } elseif ($this->queue !== []) {
            $next = array_shift($this->queue);
        }

        if ($next === null) {
            throw new LogicException('FakeTransport has no response for '.$request->method.' '.($operation === '' ? 'an unnamed operation' : $operation).'.');
        }

        if ($next instanceof Closure) {
            $next = $next($request);
        }

        if ($next instanceof ConnectionException || $next instanceof ResponseTooLargeException) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return list<Request>
     */
    public function requests(): array
    {
        return $this->requests;
    }

    /**
     * @return list<Request>
     */
    public function requestsFor(string $operation): array
    {
        return array_values(array_filter($this->requests, static fn (Request $request): bool => self::operation($request) === $operation));
    }

    /**
     * The operation name of a request, for example SdkProduct ("" when there is none).
     */
    public static function operation(Request $request): string
    {
        $query = self::payload($request)['query'] ?? null;

        return is_string($query) && preg_match('/^query (\w+)/', $query, $match) === 1 ? $match[1] : '';
    }

    /**
     * The variables a request carried.
     *
     * @return array<string, mixed>
     */
    public static function variables(Request $request): array
    {
        $variables = self::payload($request)['variables'] ?? null;

        return is_array($variables) ? $variables : [];
    }

    /**
     * The decoded JSON body of a request.
     *
     * @return array<string, mixed>
     */
    public static function payload(Request $request): array
    {
        try {
            $decoded = Json::decode($request->body);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) && ! array_is_list($decoded) ? $decoded : [];
    }
}
