<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A node of the category tree. The tree carries names and paths but no category ids: the ids come from
 * `Product::$categories`.
 */
final readonly class CategoryNode implements JsonSerializable
{
    /**
     * @param  list<CategoryNode>  $children  Empty when upstream sends null or nothing (a leaf or below the requested depth).
     */
    public function __construct(
        public string $name,
        public ?string $path,
        public array $children,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(
            Json::string($data['name'] ?? null),
            Json::optionalString($data['seoURL'] ?? null),
            array_map(self::fromArray(...), Json::optionalObjects($data['children'] ?? null)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['name' => $this->name, 'path' => $this->path, 'children' => $this->children];
    }
}
