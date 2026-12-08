<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\AmsterdamTime;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * The opening hours of one weekday. The `*Utc` values are what upstream sends ("HH:MM", seconds dropped), the other
 * two are the Europe/Amsterdam local times for the next occurrence of that weekday on or after the reference date.
 * All four are null when the store is closed that day or upstream sends nothing usable.
 */
final readonly class DayHours implements JsonSerializable
{
    public function __construct(
        public ?string $opensAtUtc,
        public ?string $closesAtUtc,
        public ?string $opensAt,
        public ?string $closesAt,
    ) {}

    /**
     * @param  string  $date  The date (YYYY-MM-DD) of the occurrence the local times are computed for.
     */
    public static function fromUpstream(#[SensitiveParameter] mixed $day, string $date): self
    {
        $hours = Json::section($day);
        $opens = Text::hourMinute($hours['opensAt'] ?? null);
        $closes = Text::hourMinute($hours['closesAt'] ?? null);

        return new self(
            $opens,
            $closes,
            $opens === null ? null : AmsterdamTime::localHourMinute($date, $opens),
            $closes === null ? null : AmsterdamTime::localHourMinute($date, $closes),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['opensAtUtc' => $this->opensAtUtc, 'closesAtUtc' => $this->closesAtUtc, 'opensAt' => $this->opensAt, 'closesAt' => $this->closesAt];
    }
}
