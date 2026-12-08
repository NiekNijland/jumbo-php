<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Support;

use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Data\Sort;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    use JumboAssertions;

    public function test_terms_are_trimmed_and_bounded(): void
    {
        $this->assertSame('melk', Input::terms("  melk\t\n"));
        $this->assertSame('melk', Input::terms("\u{00A0}melk\u{3000}"));
        $this->assertSame(str_repeat('é', 200), Input::terms(str_repeat('é', 200)));
        $this->assertSame('halfvolle melk', Input::terms('halfvolle melk'));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function invalidTerms(): iterable
    {
        yield 'empty' => ['', 'The search terms must not be blank.'];
        yield 'spaces' => ['   ', 'The search terms must not be blank.'];
        yield 'unicode spaces' => ["\u{2003}\u{00A0}", 'The search terms must not be blank.'];
        yield 'too long' => [str_repeat('a', 201), 'The search terms must be at most 200 characters.'];
        yield 'too long multibyte' => [str_repeat('é', 201), 'The search terms must be at most 200 characters.'];
        yield 'invalid utf-8' => ["mel\xB1k", 'The search terms must be valid UTF-8 text.'];
    }

    #[DataProvider('invalidTerms')]
    public function test_invalid_terms(string $value, string $message): void
    {
        $exception = $this->assertJumboError(Reason::InvalidArgument, static fn (): string => Input::terms($value));

        $this->assertSame($message, $exception->getMessage());
    }

    public function test_offset_limit_page_depth_and_portions_bounds(): void
    {
        $this->assertSame(0, Input::offset(0));
        $this->assertSame(1, Input::limit(1));
        $this->assertSame(100, Input::limit(100));
        $this->assertSame(50, Input::limit(50, 50));
        $this->assertSame(0, Input::page(0));
        $this->assertSame(50, Input::page(50));
        $this->assertSame(1, Input::depth(1));
        $this->assertSame(4, Input::depth(4));
        $this->assertSame(1, Input::portions(1));
        $this->assertSame(50, Input::portions(50));

        $cases = [
            [static fn (): int => Input::offset(-1), 'The offset must be 0 or more.'],
            [static fn (): int => Input::limit(0), 'The limit must be between 1 and 100.'],
            [static fn (): int => Input::limit(101), 'The limit must be between 1 and 100.'],
            [static fn (): int => Input::limit(51, 50), 'The limit must be between 1 and 50.'],
            [static fn (): int => Input::page(-1), 'The page must be between 0 and 50.'],
            [static fn (): int => Input::page(51), 'The page must be between 0 and 50.'],
            [static fn (): int => Input::depth(0), 'The depth must be between 1 and 4.'],
            [static fn (): int => Input::depth(5), 'The depth must be between 1 and 4.'],
            [static fn (): int => Input::portions(0), 'The portions must be between 1 and 50.'],
            [static fn (): int => Input::portions(51), 'The portions must be between 1 and 50.'],
        ];

        foreach ($cases as [$callback, $message]) {
            $this->assertSame($message, $this->assertJumboError(Reason::InvalidArgument, $callback)->getMessage());
        }
    }

    public function test_coordinates(): void
    {
        $this->assertSame(-90.0, Input::latitude(-90.0));
        $this->assertSame(180.0, Input::longitude(180.0));

        foreach ([-90.1, 90.1, NAN, INF] as $value) {
            $this->assertSame('The latitude must be between -90 and 90.', $this->assertJumboError(Reason::InvalidArgument, static fn (): float => Input::latitude($value))->getMessage());
        }

        foreach ([-180.1, 180.1, NAN, -INF] as $value) {
            $this->assertSame('The longitude must be between -180 and 180.', $this->assertJumboError(Reason::InvalidArgument, static fn (): float => Input::longitude($value))->getMessage());
        }
    }

    /**
     * @return iterable<string, array{0: string, 1: bool}>
     */
    public static function skus(): iterable
    {
        yield 'real milk' => ['771364CAN', true];
        yield 'short suffix' => ['47869PAK', true];
        yield 'two letters' => ['614386ZK', true];
        yield 'five letters' => ['1ABCDE', true];
        yield 'twelve digits' => ['123456789012AB', true];
        yield 'single digit' => ['1AB', true];
        yield 'placeholder' => ['0000000XX', true];
        yield 'no digits' => ['CAN', false];
        yield 'no letters' => ['771364', false];
        yield 'one letter' => ['771364C', false];
        yield 'six letters' => ['1ABCDEF', false];
        yield 'thirteen digits' => ['1234567890123AB', false];
        yield 'lower case' => ['771364can', false];
        yield 'leading space' => [' 771364CAN', false];
        yield 'trailing newline' => ["771364CAN\n", false];
        yield 'dash' => ['771364-CAN', false];
        yield 'empty' => ['', false];
        yield 'letters first' => ['CAN771364', false];
    }

    #[DataProvider('skus')]
    public function test_sku_pattern(string $sku, bool $valid): void
    {
        if ($valid) {
            $this->assertSame($sku, Input::sku($sku));

            return;
        }

        $exception = $this->assertJumboError(Reason::InvalidArgument, static fn (): string => Input::sku($sku));
        $this->assertSame('Supply a product sku such as 771364CAN.', $exception->getMessage());
    }

    public function test_sku_lists(): void
    {
        $this->assertSame(['771364CAN', '778088ZK'], Input::skus(['771364CAN', '778088ZK']));
        $fifty = array_map(static fn (int $i): string => $i.'AB', range(1, 50));
        $this->assertSame($fifty, Input::skus($fifty));

        $cases = [
            [[], 'Supply 1 to 50 product skus.'],
            [array_map(static fn (int $i): string => $i.'AB', range(1, 51)), 'Supply 1 to 50 product skus.'],
            [['a' => '771364CAN'], 'Supply 1 to 50 product skus.'],
            [['771364CAN', 5], 'Product skus must be strings.'],
            [['771364CAN', 'bad'], 'Supply a product sku such as 771364CAN.'],
            [['771364CAN', '771364CAN'], 'Product skus must be distinct.'],
        ];

        foreach ($cases as [$skus, $message]) {
            $this->assertSame($message, $this->assertJumboError(Reason::InvalidArgument, static fn (): array => Input::skus($skus))->getMessage());
        }
    }

    public function test_ids(): void
    {
        $this->assertSame('1460967906576', Input::categoryId('1460967906576'));
        $this->assertSame('SG8HG1_1', Input::categoryId('SG8HG1_1'));
        $this->assertSame('wa45_spellen', Input::promotionId('wa45_spellen'));
        $this->assertSame('3022915', Input::promotionId('3022915'));
        $this->assertSame('4735', Input::storeId('4735'));
        $this->assertSame('1001408', Input::recipeId('1001408'));

        $cases = [
            [static fn (): string => Input::categoryId(''), 'Supply a category id such as 1460967906576.'],
            [static fn (): string => Input::categoryId('/producten/zuivel/'), 'Supply a category id such as 1460967906576.'],
            [static fn (): string => Input::categoryId(str_repeat('a', 41)), 'Supply a category id such as 1460967906576.'],
            [static fn (): string => Input::promotionId('a b'), 'Supply a promotion id such as 3022915.'],
            [static fn (): string => Input::promotionId("3022915\n"), 'Supply a promotion id such as 3022915.'],
            [static fn (): string => Input::storeId('abc'), 'Supply a store id such as 4735.'],
            [static fn (): string => Input::storeId('12345678901'), 'Supply a store id such as 4735.'],
            [static fn (): string => Input::storeId(''), 'Supply a store id such as 4735.'],
            [static fn (): string => Input::recipeId('R1'), 'Supply a recipe id such as 1001408.'],
            [static fn (): string => Input::recipeId('1234567890123'), 'Supply a recipe id such as 1001408.'],
        ];

        foreach ($cases as [$callback, $message]) {
            $this->assertSame($message, $this->assertJumboError(Reason::InvalidArgument, $callback)->getMessage());
        }
    }

    public function test_search_options_validate_at_construction_and_build_the_input(): void
    {
        $options = new SearchOptions('  melk ', 25, 50, Sort::PriceAsc, true);

        $this->assertSame('melk', $options->query);
        $this->assertSame(
            ['searchType' => 'keyword', 'searchTerms' => 'melk', 'offSet' => 25, 'limit' => 50, 'sort' => 'PRICE_ASC', 'filters' => ['key' => 'Aanbiedingen', 'values' => ['Aanbiedingen']]],
            $options->input(),
        );
        $this->assertSame(['searchType' => 'keyword', 'searchTerms' => 'melk', 'offSet' => 0, 'limit' => 25], (new SearchOptions('melk'))->input());
        $this->assertSame(75, $options->withOffset(75)->offset);
        $this->assertSame(Sort::PriceAsc, $options->withOffset(75)->sort);
        $this->assertTrue($options->withOffset(75)->onlyPromotions);

        $this->assertJumboError(Reason::InvalidArgument, static fn (): SearchOptions => new SearchOptions(' '));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): SearchOptions => new SearchOptions('a', offset: -1));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): SearchOptions => new SearchOptions('a', limit: 101));
        $this->assertJumboError(Reason::InvalidArgument, static fn (): SearchOptions => new SearchOptions('a', limit: 0));
    }

    public function test_every_sort_maps_to_the_upstream_enum_name(): void
    {
        $this->assertSame(
            ['PRICE_ASC', 'PRICE_DESC', 'PRICE_PER_WEIGHT_MEASURE_ASC', 'RANK_A', 'RANK_B'],
            array_map(static fn (Sort $sort): string => $sort->upstream(), Sort::cases()),
        );
        $this->assertSame(
            ['price_asc', 'price_desc', 'price_per_unit_asc', 'rank_a', 'rank_b'],
            array_map(static fn (Sort $sort): string => $sort->value, Sort::cases()),
        );
    }
}
