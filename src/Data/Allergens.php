<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * Allergen lists as Jumbo sends them (lower case words; entries are kept verbatim, some carry a leading space).
 */
final readonly class Allergens implements JsonSerializable
{
    /**
     * @param  list<string>  $contains
     * @param  list<string>  $mayContain
     */
    public function __construct(
        public array $contains,
        public array $mayContain,
    ) {}

    public static function fromArray(#[SensitiveParameter] mixed $data): self
    {
        $allergens = Json::section($data);

        return new self(Json::optionalStrings($allergens['contains'] ?? null), Json::optionalStrings($allergens['mayContain'] ?? null));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['contains' => $this->contains, 'mayContain' => $this->mayContain];
    }
}
