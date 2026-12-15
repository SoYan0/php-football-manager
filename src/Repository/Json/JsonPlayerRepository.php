<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\MarketPage;
use App\Model\MarketSearch;
use App\Model\MarketSort;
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

        usort($matches, static fn (Player $a, Player $b): int => match ($search->sort) {
            MarketSort::Rating => [$b->rating, $a->price(), $a->name, $a->id] <=> [$a->rating, $b->price(), $b->name, $b->id],
            MarketSort::PriceAsc => [$a->price(), $b->rating, $a->name, $a->id] <=> [$b->price(), $a->rating, $b->name, $b->id],
            MarketSort::PriceDesc => [$b->price(), $b->rating, $a->name, $a->id] <=> [$a->price(), $a->rating, $b->name, $b->id],
            MarketSort::Youngest => [$a->age, $b->rating, $a->name, $a->id] <=> [$b->age, $a->rating, $b->name, $b->id],
        });

        return new MarketPage(
            array_slice($matches, $search->offset(), $search->perPage),
            count($matches),
            max(1, $search->page),
            $search->perPage,
        );
    }

    public function delete(int $id): void
    {
        $this->store->transactional(function () use ($id): void {
            $rows = array_values(array_filter(
                $this->store->read(self::COLLECTION),
                static fn (array $row): bool => ($row['id'] ?? null) !== $id,
            ));
            $this->store->write(self::COLLECTION, $rows);
        });
    }

    public function hasHistory(int $id): bool
    {
        foreach ($this->store->read('transfers') as $transfer) {
            if (($transfer['player_id'] ?? null) === $id) {
                return true;
            }
        }
        foreach ($this->store->read('results') as $result) {
            foreach (is_array($result['events'] ?? null) ? $result['events'] : [] as $event) {
                if (is_array($event) && ($event['player_id'] ?? null) === $id) {
                    return true;
                }
            }
        }

        return false;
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
