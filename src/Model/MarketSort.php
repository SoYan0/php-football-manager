<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Sort orders of the transfer market (FR-30). Only these values are accepted
 * from the browser (whitelist), so a sort value can never reach SQL as text.
 */
enum MarketSort: string
{
    case Rating = 'rating';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Youngest = 'age';

    public function label(): string
    {
        return match ($this) {
            self::Rating => 'En yüksek güç',
            self::PriceAsc => 'En düşük fiyat',
            self::PriceDesc => 'En yüksek fiyat',
            self::Youngest => 'En genç',
        };
    }
}
