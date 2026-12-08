<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Exception;

use RuntimeException;

/**
 * The single error type of the package. Messages are fixed strings: they never contain response bodies, headers,
 * upstream error messages or stack traces (Jumbo's internal errors expose service names and stacks), and no previous
 * exception is chained (HTTP client exceptions hold the request).
 */
final class JumboException extends RuntimeException
{
    public const string ACCESS_DENIED_HINT = 'Bypassing bot protection is not supported.';

    public function __construct(
        public readonly Reason $reason,
        string $message,
        public readonly ?int $status = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }

    public static function malformed(): self
    {
        return new self(Reason::InvalidResponse, 'Jumbo returned an unexpected response shape. The upstream contract may have changed.');
    }

    public static function invalidArgument(string $message): self
    {
        return new self(Reason::InvalidArgument, $message);
    }

    public static function configuration(string $message): self
    {
        return new self(Reason::Configuration, $message);
    }

    public static function notFound(string $message, ?int $status = null): self
    {
        return new self(Reason::NotFound, $message, $status);
    }

    public static function accessDenied(int $status): self
    {
        return new self(
            Reason::AccessDenied,
            $status === 403
                ? 'Jumbo denied the request (HTTP 403). '.self::ACCESS_DENIED_HINT
                : 'Jumbo returned a challenge or unexpected content (HTTP '.$status.'). '.self::ACCESS_DENIED_HINT,
            $status,
        );
    }

    /**
     * A GraphQL level failure. The only upstream detail ever carried over is an extension code made of capital
     * letters and underscores.
     */
    public static function graphql(?string $code, bool $authentication, int $status): self
    {
        $suffix = $code === null ? '' : ' (code '.$code.')';

        return new self(
            $authentication ? Reason::Authentication : Reason::Graphql,
            ($authentication ? 'Jumbo requires authentication for this operation' : 'Jumbo rejected the GraphQL operation').$suffix.'.',
            $status,
        );
    }
}
