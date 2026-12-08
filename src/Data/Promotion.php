<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * Promotion detail with the skus of the products it covers (fetch them with `products()->many()` for prices).
 */
final readonly class Promotion implements JsonSerializable
{
    /**
     * @param  string|null  $startsAt  ISO 8601 with offset, verbatim.
     * @param  string|null  $endsAt  ISO 8601 with offset, verbatim.
     * @param  list<string>  $tags
     * @param  list<string>  $skus
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $group,
        public ?bool $isKiesAndMix,
        public ?string $startsAt,
        public ?string $endsAt,
        public array $tags,
        public array $skus,
        public ?string $url,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $skus = [];
        foreach (Json::optionalObjects($data['products'] ?? null) as $product) {
            if (is_string($product['sku'] ?? null)) {
                $skus[] = $product['sku'];
            }
        }

        return new self(
            Json::string($data['id'] ?? null),
            Json::string($data['title'] ?? null),
            Json::optionalString($data['group'] ?? null),
            Json::optionalBoolean($data['isKiesAndMix'] ?? null),
            Json::optionalString(Json::section($data['start'] ?? null)['iso'] ?? null),
            Json::optionalString(Json::section($data['end'] ?? null)['iso'] ?? null),
            ProductPromotion::tags($data['tags'] ?? null),
            $skus,
            Text::absoluteUrl($data['url'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'group' => $this->group,
            'isKiesAndMix' => $this->isKiesAndMix,
            'startsAt' => $this->startsAt,
            'endsAt' => $this->endsAt,
            'tags' => $this->tags,
            'skus' => $this->skus,
            'url' => $this->url,
        ];
    }
}
