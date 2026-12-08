<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

/**
 * Sort orders of a product search. The value is the shared snake_case name, upstream() the Jumbo enum name.
 */
enum Sort: string
{
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case PricePerUnitAsc = 'price_per_unit_asc';
    case RankA = 'rank_a';
    case RankB = 'rank_b';

    public function upstream(): string
    {
        return match ($this) {
            self::PriceAsc => 'PRICE_ASC',
            self::PriceDesc => 'PRICE_DESC',
            self::PricePerUnitAsc => 'PRICE_PER_WEIGHT_MEASURE_ASC',
            self::RankA => 'RANK_A',
            self::RankB => 'RANK_B',
        };
    }
}
