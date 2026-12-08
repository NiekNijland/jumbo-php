<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A special day (holiday hours). The timestamps are upstream's UTC strings verbatim; `startsOn` is null for a day
 * the store is closed all day.
 */
final readonly class StoreException implements JsonSerializable
{
    public function __construct(
        public ?string $startsOn,
        public ?string $endsOn,
        public ?string $reason,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(
            Json::optionalString($data['startsOn'] ?? null),
            Json::optionalString($data['endsOn'] ?? null),
            Json::optionalString($data['reason'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['startsOn' => $this->startsOn, 'endsOn' => $this->endsOn, 'reason' => $this->reason];
    }
}
