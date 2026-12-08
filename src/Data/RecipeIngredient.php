<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A recipe ingredient. The quantity is a display string ("320 g", "1 klontje"), not a number plus unit, and both
 * strings are kept verbatim (names can carry a trailing space). `product` is null for ingredients Jumbo cannot map.
 */
final readonly class RecipeIngredient implements JsonSerializable
{
    public function __construct(
        public ?string $quantity,
        public string $name,
        public ?RecipeProduct $product,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(
            Json::optionalString($data['quantity'] ?? null),
            Json::string($data['name'] ?? null),
            RecipeProduct::fromArray($data['product'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['quantity' => $this->quantity, 'name' => $this->name, 'product' => $this->product];
    }
}
