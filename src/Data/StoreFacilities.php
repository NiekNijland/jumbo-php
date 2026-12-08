<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * Store facilities, only available for a single store (`stores()->get()`).
 */
final readonly class StoreFacilities implements JsonSerializable
{
    public function __construct(
        public ?string $pickUpType,
        public ?string $parking,
        public ?bool $pharmacy,
        public ?bool $selfScan,
        public ?bool $selfCheckout,
    ) {}

    /**
     * Null when upstream sent none of the detail fields (a list result).
     *
     * @param  array<string, mixed>  $facilities
     */
    public static function fromArray(#[SensitiveParameter] array $facilities): ?self
    {
        if (array_intersect(['pickUpType', 'parking', 'pharmacy', 'selfScan', 'selfCheckout'], array_keys($facilities)) === []) {
            return null;
        }

        return new self(
            Json::optionalString($facilities['pickUpType'] ?? null),
            Json::optionalString($facilities['parking'] ?? null),
            Json::optionalBoolean($facilities['pharmacy'] ?? null),
            Json::optionalBoolean($facilities['selfScan'] ?? null),
            Json::optionalBoolean($facilities['selfCheckout'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'pickUpType' => $this->pickUpType,
            'parking' => $this->parking,
            'pharmacy' => $this->pharmacy,
            'selfScan' => $this->selfScan,
            'selfCheckout' => $this->selfCheckout,
        ];
    }
}
