<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * Price per unit in cents (for example 100 cents per litre).
 */
final readonly class UnitPrice implements JsonSerializable
{
    public function __construct(
        public int $priceCents,
        public ?string $unit,
        public ?string $quantity,
    ) {}

    /**
     * Null when there is no unit price object or its price is not a whole number of cents.
     */
    public static function fromArray(#[SensitiveParameter] mixed $data): ?self
    {
        if ($data === null) {
            return null;
        }

        $unit = Json::object($data);
        $price = Json::optionalInteger($unit['price'] ?? null);

        return $price === null || $price < 0 ? null : new self($price, Json::optionalString($unit['unit'] ?? null), Json::optionalString($unit['quantity'] ?? null));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['priceCents' => $this->priceCents, 'unit' => $this->unit, 'quantity' => $this->quantity];
    }
}
