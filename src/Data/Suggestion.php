<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use SensitiveParameter;

final readonly class Suggestion implements JsonSerializable
{
    public function __construct(
        public string $query,
        public ?string $displayText,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        return new self(Json::string($data['query'] ?? null), Json::optionalString($data['displayText'] ?? null));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['query' => $this->query, 'displayText' => $this->displayText];
    }
}
