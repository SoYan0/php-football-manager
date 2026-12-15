<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Search and filter criteria for the transfer market (FR-17).
 */
final class MarketSearch
{
    public const PER_PAGE = 15;

    public function __construct(
        public readonly string $name = '',
        public readonly ?Position $position = null,
        public readonly ?int $maxPrice = null,
        public readonly int $page = 1,
        public readonly int $perPage = self::PER_PAGE,
        public readonly ?int $excludeTeamId = null,
        public readonly MarketSort $sort = MarketSort::Rating,
    ) {
    }

    public function offset(): int
    {
        return (max(1, $this->page) - 1) * $this->perPage;
    }
}
