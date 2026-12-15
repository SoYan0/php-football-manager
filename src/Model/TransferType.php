<?php

declare(strict_types=1);

namespace App\Model;

enum TransferType: string
{
    /** A club bought a listed player or a free agent. */
    case Purchase = 'purchase';
    /** A club sold a player to the free-agent pool at a reduced price. */
    case QuickSale = 'quick_sale';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Satın alma',
            self::QuickSale => 'Hızlı satış',
        };
    }
}
