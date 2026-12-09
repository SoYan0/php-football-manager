<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\MarketPage;
use App\Model\MarketSearch;
use App\Model\Player;
use App\Repository\PlayerRepositoryInterface;

final class JsonPlayerRepository implements PlayerRepositoryInterface
{
    private const COLLECTION = 'players';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function findById(int $id): ?Player
    {
        foreach ($this->all() as $player) {
            if ($player->id === $id) {
                return $player;
            }
        }

        return null;
    }

    public function findByTeam(int $teamId): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (Player $p): bool => $p->teamId === $teamId,
        ));
    }

    public function countByTeam(int $teamId): int
    {
        return count($this->findByTeam($teamId));
    }

    public function all(): array
    {
        return array_map(Player::fromArray(...), $this->store->read(self::COLLECTION));
    }

    /**
     * Stage 3 equivalent: SELECT ... WHERE (team_id IS NULL OR is_listed = 1)
     *   AND name LIKE ? AND position = ? AND price <= ? ORDER BY rating DESC LIMIT ? OFFSET ?
     */
    public function searchMarket(MarketSearch $search): MarketPage
    {
        $needle = mb_strtolower($search->name);
        $matches = array_filter($this->all(), static function (Player $p) use ($search, $needle): bool {
            if (!$p->isAvailable()) {
                return false;
            }
            if ($search->excludeTeamId !== null && $p->teamId === $search->excludeTeamId) {
                return false;
            }
            if ($needle !== '' && !str_contains(mb_strtolower($p->name), $needle)) {
                return false;
            }
            if ($search->position !== null && $p->position !== $search->position) {
                return false;
            }

            return $search->maxPrice === null || $p->price() <= $search->maxPrice;
        });

        usort($matches, static fn (Player $a, Player $b): int
            => [$b->rating, $a->price(), $a->name] <=> [$a->rating, $b->price(), $b->name]);

        return new MarketPage(
            array_slice($matches, $search->offset(), $search->perPage),
            count($matches),
            max(1, $search->page),
            $search->perPage,
        );
    }

    public function save(Player $player): Player
    {
        return $this->store->transactional(function () use ($player): Player {
            $rows = $this->store->read(self::COLLECTION);
            if ($player->id === 0) {
                $player->id = IdGenerator::next($rows);
            }
            $this->store->write(self::COLLECTION, IdGenerator::upsert($rows, $player->toArray()));

            return $player;
        });
    }
}
