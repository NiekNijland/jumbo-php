<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

final readonly class Manufacturer implements JsonSerializable
{
    public function __construct(
        public ?string $address,
        public ?string $phone,
        public ?string $website,
    ) {}

    public static function fromArray(#[SensitiveParameter] mixed $data): ?self
    {
        if ($data === null) {
            return null;
        }

        $manufacturer = Json::object($data);

        return new self(
            Json::optionalString($manufacturer['address'] ?? null),
            Json::optionalString($manufacturer['phone'] ?? null),
            Json::optionalString($manufacturer['website'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['address' => $this->address, 'phone' => $this->phone, 'website' => $this->website];
    }
}
