<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A category a product belongs to. The id is what `categories()->products()` needs.
 */
final readonly class ProductCategory implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $path,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(Json::string($data['id'] ?? null), Json::string($data['name'] ?? null), Json::optionalString($data['path'] ?? null));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'path' => $this->path];
    }
}
