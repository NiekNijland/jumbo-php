<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Support;

use NiekNijland\Jumbo\Exception\JumboException;

/**
 * Validation of caller input. Every failure is a JumboException with reason invalid_argument, raised before any I/O.
 */
final class Input
{
    public const string SKU_PATTERN = '/^[0-9]{1,12}[A-Z]{2,5}$/D';

    public const string ID_PATTERN = '/^[A-Za-z0-9_-]{1,40}$/D';

    public const int MAX_SKUS = 50;

    /**
     * Search terms: valid UTF-8, not blank after trimming, at most 200 characters. Returns the trimmed text.
     */
    public static function terms(string $value): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            throw JumboException::invalidArgument('The search terms must be valid UTF-8 text.');
        }

        $trimmed = Text::trim($value);

        if ($trimmed === '') {
            throw JumboException::invalidArgument('The search terms must not be blank.');
        }

        if (mb_strlen($trimmed) > 200) {
            throw JumboException::invalidArgument('The search terms must be at most 200 characters.');
        }

        return $trimmed;
    }

    public static function offset(int $value): int
    {
        if ($value < 0) {
            throw JumboException::invalidArgument('The offset must be 0 or more.');
        }

        return $value;
    }

    public static function limit(int $value, int $max = 100): int
    {
        return self::range($value, 1, $max, 'The limit');
    }

    public static function page(int $value): int
    {
        return self::range($value, 0, 50, 'The page');
    }

    public static function depth(int $value): int
    {
        return self::range($value, 1, 4, 'The depth');
    }

    public static function portions(int $value): int
    {
        return self::range($value, 1, 50, 'The portions');
    }

    public static function latitude(float $value): float
    {
        if (! is_finite($value) || $value < -90.0 || $value > 90.0) {
            throw JumboException::invalidArgument('The latitude must be between -90 and 90.');
        }

        return $value;
    }

    public static function longitude(float $value): float
    {
        if (! is_finite($value) || $value < -180.0 || $value > 180.0) {
            throw JumboException::invalidArgument('The longitude must be between -180 and 180.');
        }

        return $value;
    }

    public static function sku(string $value): string
    {
        if (preg_match(self::SKU_PATTERN, $value) !== 1) {
            throw JumboException::invalidArgument('Supply a product sku such as 771364CAN.');
        }

        return $value;
    }

    /**
     * A list of 1 to 50 distinct valid skus.
     *
     * @param  array<array-key, mixed>  $skus
     * @return list<string>
     */
    public static function skus(array $skus): array
    {
        if ($skus === [] || count($skus) > self::MAX_SKUS || ! array_is_list($skus)) {
            throw JumboException::invalidArgument('Supply 1 to 50 product skus.');
        }

        $valid = [];
        foreach ($skus as $sku) {
            if (! is_string($sku)) {
                throw JumboException::invalidArgument('Product skus must be strings.');
            }

            $valid[] = self::sku($sku);
        }

        if (count(array_unique($valid)) !== count($valid)) {
            throw JumboException::invalidArgument('Product skus must be distinct.');
        }

        return $valid;
    }

    public static function categoryId(string $value): string
    {
        if (preg_match(self::ID_PATTERN, $value) !== 1) {
            throw JumboException::invalidArgument('Supply a category id such as 1460967906576.');
        }

        return $value;
    }

    public static function promotionId(string $value): string
    {
        if (preg_match(self::ID_PATTERN, $value) !== 1) {
            throw JumboException::invalidArgument('Supply a promotion id such as 3022915.');
        }

        return $value;
    }

    public static function storeId(string $value): string
    {
        if (preg_match('/^[0-9]{1,10}$/D', $value) !== 1) {
            throw JumboException::invalidArgument('Supply a store id such as 4735.');
        }

        return $value;
    }

    public static function recipeId(string $value): string
    {
        if (preg_match('/^[0-9]{1,12}$/D', $value) !== 1) {
            throw JumboException::invalidArgument('Supply a recipe id such as 1001408.');
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw JumboException::invalidArgument($what.' must be between '.$min.' and '.$max.'.');
        }

        return $value;
    }
}
