<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Data;

use NiekNijland\Jumbo\Data\NutritionTable;
use NiekNijland\Jumbo\Data\PromotionPeriod;
use NiekNijland\Jumbo\Data\Recipe;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Testing\RecipeFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class MappersTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed}>
     */
    public static function unusableTables(): iterable
    {
        yield 'not an array' => ['table'];
        yield 'missing rows' => [['columns' => ['a']]];
        yield 'columns not a list' => [['columns' => ['a' => 'b'], 'rows' => []]];
        yield 'column not a string' => [['columns' => ['a', 1], 'rows' => []]];
        yield 'rows not a list' => [['columns' => ['a'], 'rows' => ['x' => ['a']]]];
        yield 'rows not an array' => [['columns' => ['a'], 'rows' => 'x']];
        yield 'row not a list' => [['columns' => ['a'], 'rows' => [['k' => 'v']]]];
        yield 'cell not a string' => [['columns' => ['a'], 'rows' => [['v', 2]]]];
    }

    #[DataProvider('unusableTables')]
    public function test_an_unusable_nutrition_table_is_null(mixed $table): void
    {
        $this->assertNull(NutritionTable::fromArray($table));
    }

    public function test_a_nutrition_table_keeps_nulls_and_ragged_rows(): void
    {
        $table = NutritionTable::fromArray(['columns' => ['Voedingswaarden', null], 'rows' => [['Energie', '', null], ['Vet']]]);

        $this->assertSame(['Voedingswaarden', null], $table?->columns);
        $this->assertSame([['Energie', '', null], ['Vet']], $table->rows);
    }

    public function test_promotion_period_dates_come_from_a_valid_id_suffix_only(): void
    {
        $this->assertSame(['2026-12-02', '2026-12-08'], $this->dates('actieprijs_20261202-20261208'));
        $this->assertSame([null, null], $this->dates('actieprijs'));
        $this->assertSame([null, null], $this->dates('actieprijs_20261302-20261208'));
        $this->assertSame([null, null], $this->dates('actieprijs_20261202-20261232'));
        $this->assertSame([null, null], $this->dates('actieprijs_20261202-20261208-x'));
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function dates(string $id): array
    {
        $period = PromotionPeriod::fromArray(['id' => $id, 'sections' => []]);

        return [$period->startsOn, $period->endsOn];
    }

    public function test_recipe_utensils_keep_only_named_entries(): void
    {
        $data = RecipeFactory::detail();
        $data['kitchenUtensils'] = [['id' => '1', 'name' => 'Pan'], ['id' => '2'], ['id' => '3', 'name' => 7]];

        $this->assertSame(['Pan'], Recipe::fromArray($data)->utensils);
    }

    public function test_json_helpers_are_strict_where_documented_and_lenient_elsewhere(): void
    {
        $this->assertSame(3, Json::optionalInteger('3'));
        $this->assertSame(3, Json::optionalInteger(3.0));
        $this->assertNull(Json::optionalInteger(3.5));
        $this->assertNull(Json::optionalInteger('3.5'));
        $this->assertNull(Json::optionalInteger(INF));
        $this->assertSame(2.5, Json::optionalNumber(2.5));
        $this->assertNull(Json::optionalNumber(NAN));
        $this->assertNull(Json::optionalNumber('2'));
        $this->assertTrue(Json::optionalBoolean(true));
        $this->assertNull(Json::optionalBoolean('true'));
        $this->assertSame(['a'], Json::optionalStrings(['a', 1, null]));
        $this->assertSame([], Json::optionalStrings('a'));
        $this->assertSame([], Json::optionalStrings(['k' => 'a']));
        $this->assertSame([], Json::section(null));
        $this->assertSame([], Json::optionalObjects(null));
        $this->assertSame(['1' => 'x'], Json::members(['1' => 'x']));
        $this->assertSame(['a' => 1], Json::object((object) ['a' => 1]));
        $this->assertTrue(Json::boolean(true));
        $this->assertSame(5, Json::integer(5, 5));
    }

    /**
     * @return iterable<string, array<callable>>
     */
    public static function malformedCalls(): iterable
    {
        yield 'object from list' => [static fn (): array => Json::object([1, 2])];
        yield 'object from scalar' => [static fn (): array => Json::object('x')];
        yield 'objects from map' => [static fn (): array => Json::objects(['a' => []])];
        yield 'objects with scalar member' => [static fn (): array => Json::objects([1])];
        yield 'string from int' => [static fn (): string => Json::string(1)];
        yield 'integer below minimum' => [static fn (): int => Json::integer(-1)];
        yield 'integer from string' => [static fn (): int => Json::integer('1')];
        yield 'boolean from int' => [static fn (): bool => Json::boolean(1)];
    }

    #[DataProvider('malformedCalls')]
    public function test_malformed_values_raise_invalid_response(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected JumboException.');
        } catch (JumboException $exception) {
            $this->assertSame(Reason::InvalidResponse, $exception->reason);
        }
    }

    public function test_decode_keeps_empty_objects_and_numeric_keyed_objects_as_objects(): void
    {
        $decoded = Json::decode('{"empty":{},"numbers":{"0":"a","1":"b"},"list":[1,{"x":[]}],"map":{"k":null}}');

        $this->assertIsArray($decoded);
        $this->assertInstanceOf(stdClass::class, $decoded['empty']);
        $this->assertInstanceOf(stdClass::class, $decoded['numbers']);
        $this->assertSame([1, ['x' => []]], $decoded['list']);
        $this->assertSame(['k' => null], $decoded['map']);
    }
}
