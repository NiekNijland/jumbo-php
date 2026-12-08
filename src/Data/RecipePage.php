<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

final readonly class RecipePage implements JsonSerializable
{
    /**
     * @param  list<RecipeSummary>  $recipes
     */
    public function __construct(
        public array $recipes,
        public int $count,
        public int $offset,
        public int $limit,
    ) {}

    /**
     * @param  array<string, mixed>  $search  The `searchRecipes` object.
     */
    public static function fromArray(#[SensitiveParameter] array $search, int $requestedOffset, int $requestedLimit): self
    {
        return new self(
            array_map(RecipeSummary::fromArray(...), Json::optionalObjects($search['items'] ?? null)),
            Json::integer($search['count'] ?? null),
            Json::optionalInteger($search['start'] ?? null) ?? $requestedOffset,
            $requestedLimit,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['recipes' => $this->recipes, 'count' => $this->count, 'offset' => $this->offset, 'limit' => $this->limit];
    }
}
