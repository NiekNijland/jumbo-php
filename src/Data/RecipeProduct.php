<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\ProductFields;
use SensitiveParameter;

/**
 * The purchasable product Jumbo maps a recipe ingredient to.
 */
final readonly class RecipeProduct implements JsonSerializable
{
    public function __construct(
        public string $sku,
        public ?string $title,
        public ?int $priceCents,
        public ?int $promoPriceCents,
    ) {}

    public static function fromArray(#[SensitiveParameter] mixed $data): ?self
    {
        if ($data === null) {
            return null;
        }

        $product = Json::object($data);
        $price = Json::section($product['price'] ?? null);

        return new self(
            Json::string($product['sku'] ?? null),
            Json::optionalString($product['title'] ?? null),
            ProductFields::cents($price['price'] ?? null),
            ProductFields::cents($price['promoPrice'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['sku' => $this->sku, 'title' => $this->title, 'priceCents' => $this->priceCents, 'promoPriceCents' => $this->promoPriceCents];
    }
}
