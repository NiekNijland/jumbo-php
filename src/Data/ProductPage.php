<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * One page of search or category results. `limit` is soft upstream, so a page can hold more products than asked for;
 * products are de-duplicated by sku (sponsored slots repeat items) and the first occurrence wins.
 */
final readonly class ProductPage implements JsonSerializable
{
    /**
     * @param  list<ProductSummary>  $products
     */
    public function __construct(
        public array $products,
        public int $count,
        public int $offset,
        public int $limit,
    ) {}

    /**
     * @param  array<string, mixed>  $search  The `searchProducts` object.
     */
    public static function fromArray(#[SensitiveParameter] array $search, int $requestedOffset, int $requestedLimit): self
    {
        $products = [];
        foreach (Json::optionalObjects($search['products'] ?? null) as $product) {
            $summary = ProductSummary::fromArray($product);
            $products[$summary->sku] ??= $summary;
        }

        return new self(
            array_values($products),
            Json::integer($search['count'] ?? null),
            Json::optionalInteger($search['start'] ?? null) ?? $requestedOffset,
            $requestedLimit,
        );
    }

    public function hasNextPage(): bool
    {
        return $this->offset + count($this->products) < $this->count;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'products' => $this->products,
            'count' => $this->count,
            'offset' => $this->offset,
            'limit' => $this->limit,
            'hasNextPage' => $this->hasNextPage(),
        ];
    }
}
