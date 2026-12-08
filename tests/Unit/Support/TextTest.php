<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Support;

use NiekNijland\Jumbo\Support\AmsterdamTime;
use NiekNijland\Jumbo\Support\CanonicalJson;
use NiekNijland\Jumbo\Support\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class TextTest extends TestCase
{
    public function test_absolute_url(): void
    {
        $this->assertSame('https://www.jumbo.com/producten/x-1AB', Text::absoluteUrl('/producten/x-1AB'));
        $this->assertSame('https://www.jumbo.com/dam-images/a.png', Text::absoluteUrl('https://www.jumbo.com/dam-images/a.png'));
        $this->assertSame('https://recipe-service.prod.cloud.jumbo.com/a', Text::absoluteUrl('https://recipe-service.prod.cloud.jumbo.com/a'));

        $this->assertSame('https://www.jumbo.com//evil.example/x', Text::absoluteUrl('//evil.example/x'));

        foreach ([null, 5, [], 'http://www.jumbo.com/x', 'producten/x', ''] as $value) {
            $this->assertNull(Text::absoluteUrl($value), var_export($value, true));
        }
    }

    /**
     * @return iterable<string, array{0: mixed, 1: int|float|null}>
     */
    public static function numbers(): iterable
    {
        yield 'int' => [5, 5];
        yield 'float' => [0.55, 0.55];
        yield 'integral float stays float' => [100.0, 100.0];
        yield 'decimal string' => ['0.55', 0.55];
        yield 'decimal string with trailing zero' => ['1.10', 1.1];
        yield 'integral decimal string' => ['3.00', 3.0];
        yield 'digit string' => ['12', 12];
        yield 'negative decimal string' => ['-1.5', -1.5];
        yield 'huge digit string' => ['1234567890123456', null];
        yield 'not numeric' => ['abc', null];
        yield 'comma decimal' => ['1,5', null];
        yield 'exponent' => ['1e5', null];
        yield 'empty' => ['', null];
        yield 'padded' => [' 1', null];
        yield 'null' => [null, null];
        yield 'bool' => [true, null];
        yield 'array' => [[1], null];
        yield 'nan' => [NAN, null];
        yield 'infinity' => [INF, null];
    }

    #[DataProvider('numbers')]
    public function test_number(mixed $value, int|float|null $expected): void
    {
        $this->assertSame($expected, Text::number($value));
    }

    public function test_trim_removes_unicode_whitespace_only_at_the_edges(): void
    {
        $this->assertSame('a  b', Text::trim("\u{00A0} a  b \u{2003}\n"));
        $this->assertSame('', Text::trim(" \t"));
        $this->assertSame('x', Text::trim('x'));
    }

    /**
     * @return iterable<string, array{0: mixed, 1: string|null}>
     */
    public static function hourMinutes(): iterable
    {
        yield 'upstream form' => ['07:00:00.000Z', '07:00'];
        yield 'no fraction' => ['19:30:00Z', '19:30'];
        yield 'no seconds' => ['09:05', '09:05'];
        yield 'with Z' => ['23:59Z', '23:59'];
        yield 'midnight' => ['00:00:00.000Z', '00:00'];
        yield 'hour 24' => ['24:00:00.000Z', null];
        yield 'minute 60' => ['07:60:00.000Z', null];
        yield 'one digit hour' => ['7:00', null];
        yield 'date time' => ['2026-12-08T07:00:00Z', null];
        yield 'empty' => ['', null];
        yield 'null' => [null, null];
        yield 'number' => [700, null];
    }

    #[DataProvider('hourMinutes')]
    public function test_hour_minute(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, Text::hourMinute($value));
    }

    public function test_coordinates_are_formatted_for_a_variable(): void
    {
        $this->assertSame('52.0919', Text::coordinate(52.0919));
        $this->assertSame('5.1229', Text::coordinate(5.1229));
        $this->assertSame('52.123457', Text::coordinate(52.12345678));
        $this->assertSame('5', Text::coordinate(5.0));
        $this->assertSame('-0.5', Text::coordinate(-0.5));
        $this->assertSame('0', Text::coordinate(-0.0000001));
        $this->assertSame('0', Text::coordinate(0.0));
        $this->assertSame('100', Text::coordinate(100.0));
    }

    public function test_canonical_json_has_a_stable_shape(): void
    {
        $json = CanonicalJson::encode(['a' => 1.0, 'b' => [], 'c' => new stdClass, 'd' => "é/<>&\u{2028}", 'e' => [1, 2], 'f' => null]);

        $this->assertSame("{\n  \"a\": 1.0,\n  \"b\": [],\n  \"c\": {},\n  \"d\": \"é/<>&\u{2028}\",\n  \"e\": [\n    1,\n    2\n  ],\n  \"f\": null\n}\n", $json);
    }

    public function test_europe_amsterdam_offsets_around_both_2026_transitions(): void
    {
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(0, 59, 59, 3, 29, 2026)));
        $this->assertSame(7200, AmsterdamTime::offsetAt(gmmktime(1, 0, 0, 3, 29, 2026)));
        $this->assertSame(7200, AmsterdamTime::offsetAt(gmmktime(0, 59, 59, 10, 25, 2026)));
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(1, 0, 0, 10, 25, 2026)));
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(12, 0, 0, 1, 15, 2026)));
        $this->assertSame(7200, AmsterdamTime::offsetAt(gmmktime(12, 0, 0, 7, 15, 2026)));
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(12, 0, 0, 12, 31, 2026)));
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function transitionDays(): iterable
    {
        yield '2024' => [2024, 31, 27];
        yield '2025' => [2025, 30, 26];
        yield '2026' => [2026, 29, 25];
        yield '2027' => [2027, 28, 31];
        yield '2028' => [2028, 26, 29];
        yield '2030' => [2030, 31, 27];
    }

    #[DataProvider('transitionDays')]
    public function test_the_last_sundays_of_march_and_october(int $year, int $marchDay, int $octoberDay): void
    {
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(0, 59, 59, 3, $marchDay, $year)));
        $this->assertSame(7200, AmsterdamTime::offsetAt(gmmktime(1, 0, 0, 3, $marchDay, $year)));
        $this->assertSame(7200, AmsterdamTime::offsetAt(gmmktime(0, 59, 59, 10, $octoberDay, $year)));
        $this->assertSame(3600, AmsterdamTime::offsetAt(gmmktime(1, 0, 0, 10, $octoberDay, $year)));
    }

    public function test_local_times_on_the_transition_days_use_the_offset_of_each_instant(): void
    {
        $this->assertSame('01:30', AmsterdamTime::localHourMinute('2026-03-29', '00:30'));
        $this->assertSame('03:00', AmsterdamTime::localHourMinute('2026-03-29', '01:00'));
        $this->assertSame('11:00', AmsterdamTime::localHourMinute('2026-03-29', '09:00'));
        $this->assertSame('02:30', AmsterdamTime::localHourMinute('2026-10-25', '00:30'));
        $this->assertSame('02:00', AmsterdamTime::localHourMinute('2026-10-25', '01:00'));
        $this->assertSame('10:00', AmsterdamTime::localHourMinute('2026-10-25', '09:00'));
    }

    public function test_local_times_in_winter_and_summer(): void
    {
        $this->assertSame('08:00', AmsterdamTime::localHourMinute('2026-12-14', '07:00'));
        $this->assertSame('09:00', AmsterdamTime::localHourMinute('2026-07-13', '07:00'));
        $this->assertSame('01:30', AmsterdamTime::localHourMinute('2026-07-13', '23:30'));
        $this->assertSame('00:30', AmsterdamTime::localHourMinute('2026-12-14', '23:30'));
        $this->assertSame('02:00', AmsterdamTime::localHourMinute('2026-07-13', '00:00'));
    }

    public function test_the_amsterdam_date_follows_local_midnight(): void
    {
        $this->assertSame('2026-12-07', AmsterdamTime::dateAt(gmmktime(22, 59, 59, 12, 7, 2026)));
        $this->assertSame('2026-12-08', AmsterdamTime::dateAt(gmmktime(23, 0, 0, 12, 7, 2026)));
        $this->assertSame('2026-06-30', AmsterdamTime::dateAt(gmmktime(21, 59, 59, 6, 30, 2026)));
        $this->assertSame('2026-07-01', AmsterdamTime::dateAt(gmmktime(22, 0, 0, 6, 30, 2026)));
        $this->assertSame('2027-01-01', AmsterdamTime::dateAt(gmmktime(23, 0, 0, 12, 31, 2026)));
    }

    public function test_next_weekday_on_or_after_a_date(): void
    {
        $this->assertSame('2026-12-08', AmsterdamTime::nextWeekday('2026-12-08', 2));
        $this->assertSame('2026-12-14', AmsterdamTime::nextWeekday('2026-12-08', 1));
        $this->assertSame('2026-12-13', AmsterdamTime::nextWeekday('2026-12-08', 7));
        $this->assertSame('2027-01-01', AmsterdamTime::nextWeekday('2026-12-29', 5));
        $this->assertSame('2028-02-29', AmsterdamTime::nextWeekday('2028-02-26', 2));
        $this->assertSame('2026-03-29', AmsterdamTime::nextWeekday('2026-03-26', 7));
        $this->assertSame('1970-01-01', AmsterdamTime::nextWeekday('1970-01-01', 4));
    }
}
