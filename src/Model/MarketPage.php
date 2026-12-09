<?php

declare(strict_types=1);

namespace App\Model;

final class MarketPage
{
    /**
     * @param list<Player> $players
     */
    public function __construct(
        public readonly array $players,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    public function pageCount(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }
}
