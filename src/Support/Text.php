<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Support;

use SensitiveParameter;

/**
 * Text and number helpers shared by every mapper.
 */
final class Text
{
    public const string CANONICAL_ORIGIN = 'https://www.jumbo.com';

    /** Whitespace as defined for trim(): the same set in every port. */
    private const string WHITESPACE = '[\x{0009}-\x{000D}\x{0020}\x{0085}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]';

    /**
     * https://www.jumbo.com plus a path starting with "/"; https:// URLs are kept; anything else is null.
     */
    public static function absoluteUrl(#[SensitiveParameter] mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        if (str_starts_with($value, '/')) {
            return self::CANONICAL_ORIGIN.$value;
        }

        return str_starts_with($value, 'https://') ? $value : null;
    }

    /**
     * A number as upstream wrote it (int stays int, float stays float). Numeric strings are converted: a string with
     * a decimal point becomes a float, any other digit string an integer. Everything else is null.
     */
    public static function number(#[SensitiveParameter] mixed $value): int|float|null
    {
        if (is_int($value) || (is_float($value) && is_finite($value))) {
            return $value;
        }

        if (! is_string($value) || preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $value) !== 1) {
            return null;
        }

        if (str_contains($value, '.')) {
            return (float) $value;
        }

        return strlen($value) > 15 ? null : (int) $value;
    }

    /**
     * Removes leading and trailing whitespace (the set above, so also no-break spaces).
     */
    public static function trim(string $value): string
    {
        return preg_replace('/^'.self::WHITESPACE.'+|'.self::WHITESPACE.'+$/u', '', $value) ?? '';
    }

    /**
     * The "HH:MM" of an upstream UTC time such as "07:00:00.000Z" (seconds, fraction and the Z are dropped).
     */
    public static function hourMinute(#[SensitiveParameter] mixed $value): ?string
    {
        if (is_string($value) && preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9](?:\.[0-9]+)?)?Z?$/D', $value, $match) === 1) {
            return $match[1].':'.$match[2];
        }

        return null;
    }

    /**
     * Formats a coordinate for a variable: "." separator, at most six decimals, no trailing zeros.
     */
    public static function coordinate(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
