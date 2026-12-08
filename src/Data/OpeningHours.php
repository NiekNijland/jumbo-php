<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\AmsterdamTime;
use SensitiveParameter;

/**
 * Regular opening hours per weekday, always monday to sunday in that order. Special days are `Store::$exceptions`.
 */
final readonly class OpeningHours implements JsonSerializable
{
    public const array WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /**
     * @param  array<string, DayHours>  $days  Keyed by lower-case weekday name.
     */
    public function __construct(
        public array $days,
    ) {}

    /**
     * @param  array<string, mixed>  $upstream  The `openingHours` object.
     * @param  string  $today  The reference date (YYYY-MM-DD, Europe/Amsterdam).
     */
    public static function fromArray(#[SensitiveParameter] array $upstream, string $today): self
    {
        $days = [];
        foreach (self::WEEKDAYS as $index => $weekday) {
            $days[$weekday] = DayHours::fromUpstream($upstream[$weekday] ?? null, AmsterdamTime::nextWeekday($today, $index + 1));
        }

        return new self($days);
    }

    public function day(string $weekday): ?DayHours
    {
        return $this->days[$weekday] ?? null;
    }

    /**
     * @return array<string, DayHours>
     */
    public function jsonSerialize(): array
    {
        return $this->days;
    }
}
