<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Support;

/**
 * Europe/Amsterdam without a time zone database: UTC+1, and UTC+2 from 01:00 UTC on the last Sunday of March until
 * 01:00 UTC on the last Sunday of October (the EU rule). Plain integer calendar arithmetic, so every port computes
 * exactly the same.
 */
final class AmsterdamTime
{
    /**
     * Offset from UTC in seconds at a unix instant.
     */
    public static function offsetAt(int $unix): int
    {
        $year = (int) gmdate('Y', $unix);
        $start = self::unix($year, 3, self::lastSunday($year, 3), 1, 0);
        $end = self::unix($year, 10, self::lastSunday($year, 10), 1, 0);

        return $unix >= $start && $unix < $end ? 7200 : 3600;
    }

    /**
     * The calendar date (YYYY-MM-DD) in Amsterdam at a unix instant.
     */
    public static function dateAt(int $unix): string
    {
        return gmdate('Y-m-d', $unix + self::offsetAt($unix));
    }

    /**
     * The first date on or after $date (YYYY-MM-DD) that falls on a weekday, 1 = Monday to 7 = Sunday.
     */
    public static function nextWeekday(string $date, int $isoWeekday): string
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));
        $days = self::daysFromCivil($year, $month, $day);

        return gmdate('Y-m-d', ($days + (($isoWeekday - self::isoWeekday($days) + 7) % 7)) * 86400);
    }

    /**
     * The Amsterdam "HH:MM" for a UTC "HH:MM" on a date (YYYY-MM-DD). The offset is evaluated at that instant, so a
     * time after midnight wraps around and carries no date.
     */
    public static function localHourMinute(string $date, string $utcHourMinute): string
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));
        [$hour, $minute] = array_map(intval(...), explode(':', $utcHourMinute));
        $unix = self::unix($year, $month, $day, $hour, $minute);

        return gmdate('H:i', $unix + self::offsetAt($unix));
    }

    private static function unix(int $year, int $month, int $day, int $hour, int $minute): int
    {
        return self::daysFromCivil($year, $month, $day) * 86400 + $hour * 3600 + $minute * 60;
    }

    /**
     * Day of the month of the last Sunday of March or October (both months have 31 days).
     */
    private static function lastSunday(int $year, int $month): int
    {
        return 31 - (self::isoWeekday(self::daysFromCivil($year, $month, 31)) % 7);
    }

    /**
     * 1 = Monday to 7 = Sunday for a number of days since 1970-01-01 (a Thursday).
     */
    private static function isoWeekday(int $days): int
    {
        return ((($days + 3) % 7) + 7) % 7 + 1;
    }

    /**
     * Days since 1970-01-01 of a proleptic Gregorian date.
     */
    private static function daysFromCivil(int $year, int $month, int $day): int
    {
        $year -= $month <= 2 ? 1 : 0;
        $era = intdiv($year >= 0 ? $year : $year - 399, 400);
        $yearOfEra = $year - $era * 400;
        $dayOfYear = intdiv(153 * ($month + ($month > 2 ? -3 : 9)) + 2, 5) + $day - 1;
        $dayOfEra = $yearOfEra * 365 + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100) + $dayOfYear;

        return $era * 146097 + $dayOfEra - 719468;
    }
}
