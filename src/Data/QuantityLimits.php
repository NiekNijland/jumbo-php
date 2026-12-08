<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * How many units can be ordered at once. The numbers keep their upstream form (99.0 stays 99.0).
 */
final readonly class QuantityLimits implements JsonSerializable
{
    public function __construct(
        public int|float|null $min,
        public int|float|null $max,
        public int|float|null $step,
        public int|float|null $default,
    ) {}

    public static function fromArray(#[SensitiveParameter] mixed $data): ?self
    {
        if ($data === null) {
            return null;
        }

        $quantity = Json::object($data);

        return new self(
            Json::optionalNumber($quantity['minAmount'] ?? null),
            Json::optionalNumber($quantity['maxAmount'] ?? null),
            Json::optionalNumber($quantity['stepAmount'] ?? null),
            Json::optionalNumber($quantity['defaultAmount'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['min' => $this->min, 'max' => $this->max, 'step' => $this->step, 'default' => $this->default];
    }
}
