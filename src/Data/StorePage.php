<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * One page (ten stores, nearest first) of a store search by coordinates.
 */
final readonly class StorePage implements JsonSerializable
{
    /**
     * @param  list<Store>  $stores
     */
    public function __construct(
        public array $stores,
        public int $totalCount,
        public int $totalPages,
        public int $page,
    ) {}

    /**
     * @param  array<string, mixed>  $search  The `storesByCoordinates` object.
     */
    public static function fromArray(#[SensitiveParameter] array $search, int $requestedPage, string $today): self
    {
        return new self(
            array_map(static fn (array $store): Store => Store::fromArray($store, $today), Json::optionalObjects($search['stores'] ?? null)),
            Json::integer($search['totalCount'] ?? null),
            Json::integer($search['totalPages'] ?? null),
            Json::optionalInteger($search['page'] ?? null) ?? $requestedPage,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['stores' => $this->stores, 'totalCount' => $this->totalCount, 'totalPages' => $this->totalPages, 'page' => $this->page];
    }
}
