<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MarketPage;
use App\Model\MarketSearch;
use App\Model\Player;

interface PlayerRepositoryInterface
{
    public function findById(int $id): ?Player;

    /** @return list<Player> */
    public function findByTeam(int $teamId): array;

    public function countByTeam(int $teamId): int;

    /** @return list<Player> */
    public function all(): array;

    /** Listed players and free agents matching the criteria, best rating first. */
    public function searchMarket(MarketSearch $search): MarketPage;

    public function save(Player $player): Player;

    public function delete(int $id): void;

    /** True when the player has scored or been transferred: such a player is kept for the history (FR-26). */
    public function hasHistory(int $id): bool;
}
