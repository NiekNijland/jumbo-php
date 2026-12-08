<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

final readonly class ProductImage implements JsonSerializable
{
    public function __construct(
        public string $url,
        public ?string $type,
    ) {}

    /**
     * Null when the entry has no usable image URL.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): ?self
    {
        $url = Text::absoluteUrl($data['image'] ?? null);

        return $url === null ? null : new self($url, is_string($data['type'] ?? null) ? $data['type'] : null);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['url' => $this->url, 'type' => $this->type];
    }
}
