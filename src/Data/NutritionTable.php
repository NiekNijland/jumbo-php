<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use SensitiveParameter;

/**
 * The untyped nutrition table exactly as Jumbo sends it: a header row and string rows. Units live inside the strings,
 * the energy row is split over two rows (kJ, kCal), cells can be empty or null and a footnote can be a one cell row.
 */
final readonly class NutritionTable implements JsonSerializable
{
    /**
     * @param  list<string|null>  $columns
     * @param  list<list<string|null>>  $rows
     */
    public function __construct(
        public array $columns,
        public array $rows,
    ) {}

    /**
     * Null when the table is absent or is not a header list plus a list of cell lists.
     */
    public static function fromArray(#[SensitiveParameter] mixed $data): ?self
    {
        if (! is_array($data) || ! isset($data['columns'], $data['rows'])) {
            return null;
        }

        $columns = self::cells($data['columns']);

        if ($columns === null || ! is_array($data['rows']) || ! array_is_list($data['rows'])) {
            return null;
        }

        $rows = [];
        foreach ($data['rows'] as $row) {
            $cells = self::cells($row);

            if ($cells === null) {
                return null;
            }

            $rows[] = $cells;
        }

        return new self($columns, $rows);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['columns' => $this->columns, 'rows' => $this->rows];
    }

    /**
     * @return list<string|null>|null
     */
    private static function cells(#[SensitiveParameter] mixed $value): ?array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return null;
        }

        $cells = [];
        foreach ($value as $cell) {
            if ($cell !== null && ! is_string($cell)) {
                return null;
            }

            $cells[] = $cell;
        }

        return $cells;
    }
}
