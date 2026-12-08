<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * Recipe detail. The recipe nutrition values are not exposed: they are all zero for the recipes sampled.
 */
final readonly class Recipe implements JsonSerializable
{
    /**
     * @param  list<string>  $steps
     * @param  list<string>  $utensils  Names of the kitchen utensils.
     * @param  list<RecipeIngredient>  $ingredients
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $description,
        public ?int $minutes,
        public ?string $course,
        public ?string $dishType,
        public ?int $numberOfPersons,
        public ?string $imageUrl,
        public ?string $url,
        public array $steps,
        public ?string $tip,
        public array $utensils,
        public array $ingredients,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $utensils = [];
        foreach (Json::optionalObjects($data['kitchenUtensils'] ?? null) as $utensil) {
            if (is_string($utensil['name'] ?? null)) {
                $utensils[] = $utensil['name'];
            }
        }

        return new self(
            Json::string($data['id'] ?? null),
            Json::string($data['title'] ?? null),
            Json::optionalString($data['description'] ?? null),
            Json::optionalInteger($data['time'] ?? null),
            Json::optionalString($data['course'] ?? null),
            Json::optionalString($data['dishType'] ?? null),
            Json::optionalInteger($data['numberOfPersons'] ?? null),
            Text::absoluteUrl($data['fullImageUrl'] ?? null),
            Text::absoluteUrl($data['link'] ?? null),
            Json::optionalStrings($data['instructions'] ?? null),
            Json::optionalString($data['cookingTip'] ?? null),
            $utensils,
            array_map(RecipeIngredient::fromArray(...), Json::optionalObjects($data['ingredients'] ?? null)),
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
            'description' => $this->description,
            'minutes' => $this->minutes,
            'course' => $this->course,
            'dishType' => $this->dishType,
            'numberOfPersons' => $this->numberOfPersons,
            'imageUrl' => $this->imageUrl,
            'url' => $this->url,
            'steps' => $this->steps,
            'tip' => $this->tip,
            'utensils' => $this->utensils,
            'ingredients' => $this->ingredients,
        ];
    }
}
