<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A promotion attached to a product. Multi-buy deals ("1+1 gratis") appear as tags, the price stays unchanged.
 */
final readonly class ProductPromotion implements JsonSerializable
{
    /**
     * @param  list<string>  $tags
     * @param  string|null  $startsAt  ISO 8601 with offset, verbatim.
     * @param  string|null  $endsAt  ISO 8601 with offset, verbatim.
     */
    public function __construct(
        public string $id,
        public array $tags,
        public ?string $startsAt,
        public ?string $endsAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(
            Json::string($data['id'] ?? null),
            self::tags($data['tags'] ?? null),
            Json::optionalString(Json::section($data['start'] ?? null)['iso'] ?? null),
            Json::optionalString(Json::section($data['end'] ?? null)['iso'] ?? null),
        );
    }

    /**
     * The `text` of each tag object, in order.
     *
     * @return list<string>
     */
    public static function tags(#[SensitiveParameter] mixed $tags): array
    {
        $texts = [];
        foreach (Json::optionalObjects($tags) as $tag) {
            if (is_string($tag['text'] ?? null)) {
                $texts[] = $tag['text'];
            }
        }

        return $texts;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'tags' => $this->tags, 'startsAt' => $this->startsAt, 'endsAt' => $this->endsAt];
    }
}
