<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use NiekNijland\Jumbo\Support\Input;

/**
 * Options of a keyword search. Validated at construction, before any I/O. The page size is kept small on purpose
 * (at most 100) and `limit` is soft upstream: a page can hold a few more products.
 */
final readonly class SearchOptions
{
    public string $query;

    public function __construct(
        string $query,
        public int $offset = 0,
        public int $limit = 25,
        public ?Sort $sort = null,
        public bool $onlyPromotions = false,
    ) {
        $this->query = Input::terms($query);
        Input::offset($offset);
        Input::limit($limit);
    }

    public function withOffset(int $offset): self
    {
        return new self($this->query, $offset, $this->limit, $this->sort, $this->onlyPromotions);
    }

    /**
     * The `input` variable of the search document, keys in the shared order.
     *
     * @return array<string, mixed>
     */
    public function input(): array
    {
        $input = ['searchType' => 'keyword', 'searchTerms' => $this->query, 'offSet' => $this->offset, 'limit' => $this->limit];

        if ($this->sort instanceof Sort) {
            $input['sort'] = $this->sort->upstream();
        }

        if ($this->onlyPromotions) {
            $input['filters'] = ['key' => 'Aanbiedingen', 'values' => ['Aanbiedingen']];
        }

        return $input;
    }
}
