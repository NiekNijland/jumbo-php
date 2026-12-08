<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * A recipe as listed in a search. Calories are 0 for the sampled recipes: do not rely on them.
 */
final readonly class RecipeSummary implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $title,
        public ?int $minutes,
        public ?string $url,
        public ?int $numberOfIngredients,
        public ?int $numberOfPersons,
        public int|float|null $calories,
        public ?string $course,
        public int|float|null $ratingValue,
        public ?int $ratingCount,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $rating = Json::section($data['rating'] ?? null);

        return new self(
            Json::string($data['id'] ?? null),
            Json::string($data['title'] ?? null),
            Json::optionalInteger($data['time'] ?? null),
            Text::absoluteUrl($data['link'] ?? null),
            Json::optionalInteger($data['numberOfIngredients'] ?? null),
            Json::optionalInteger($data['numberOfPersons'] ?? null),
            Json::optionalNumber($data['calories'] ?? null),
            Json::optionalString($data['course'] ?? null),
            Json::optionalNumber($rating['value'] ?? null),
            Json::optionalInteger($rating['count'] ?? null),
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
            'minutes' => $this->minutes,
            'url' => $this->url,
            'numberOfIngredients' => $this->numberOfIngredients,
            'numberOfPersons' => $this->numberOfPersons,
            'calories' => $this->calories,
            'course' => $this->course,
            'ratingValue' => $this->ratingValue,
            'ratingCount' => $this->ratingCount,
        ];
    }
}
