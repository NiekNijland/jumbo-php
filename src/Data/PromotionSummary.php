<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * A promotion as listed in a promotion period. The skus come from `promotions()->get()`.
 */
final readonly class PromotionSummary implements JsonSerializable
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $subtitle,
        public array $tags,
        public ?string $url,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(
            Json::string($data['id'] ?? null),
            Json::string($data['title'] ?? null),
            Json::optionalString($data['subtitle'] ?? null),
            ProductPromotion::tags($data['tags'] ?? null),
            Text::absoluteUrl($data['url'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'subtitle' => $this->subtitle, 'tags' => $this->tags, 'url' => $this->url];
    }
}
