<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

/**
 * A runtime of the curated "actieprijs" promotion tab (Jumbo's promo weeks run Wednesday to Tuesday). This is a
 * selection, not the complete promo catalogue; use a product search with `onlyPromotions` for that.
 */
final readonly class PromotionPeriod implements JsonSerializable
{
    /**
     * @param  string|null  $startsOn  YYYY-MM-DD from the id suffix `_YYYYMMDD-YYYYMMDD`, else null.
     * @param  string|null  $endsOn  YYYY-MM-DD from the id suffix, else null.
     * @param  list<PromotionSummary>  $promotions  All sections, flattened in order.
     */
    public function __construct(
        public string $id,
        public ?string $title,
        public ?string $shortTitle,
        public ?string $startsOn,
        public ?string $endsOn,
        public array $promotions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $id = Json::string($data['id'] ?? null);

        $promotions = [];
        foreach (Json::optionalObjects($data['sections'] ?? null) as $section) {
            foreach (Json::optionalObjects($section['promotions'] ?? null) as $promotion) {
                $promotions[] = PromotionSummary::fromArray($promotion);
            }
        }

        [$startsOn, $endsOn] = self::dates($id);

        return new self(
            $id,
            Json::optionalString($data['title'] ?? null),
            Json::optionalString($data['shortTitle'] ?? null),
            $startsOn,
            $endsOn,
            $promotions,
        );
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private static function dates(string $id): array
    {
        if (preg_match('/_([0-9]{4})([0-9]{2})([0-9]{2})-([0-9]{4})([0-9]{2})([0-9]{2})$/D', $id, $match) !== 1
            || ! checkdate((int) $match[2], (int) $match[3], (int) $match[1])
            || ! checkdate((int) $match[5], (int) $match[6], (int) $match[4])) {
            return [null, null];
        }

        return [$match[1].'-'.$match[2].'-'.$match[3], $match[4].'-'.$match[5].'-'.$match[6]];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'shortTitle' => $this->shortTitle,
            'startsOn' => $this->startsOn,
            'endsOn' => $this->endsOn,
            'promotions' => $this->promotions,
        ];
    }
}
