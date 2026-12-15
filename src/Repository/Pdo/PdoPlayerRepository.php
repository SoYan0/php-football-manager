<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\MarketPage;
use App\Model\MarketSearch;
use App\Model\Player;
use App\Repository\PlayerRepositoryInterface;

final class PdoPlayerRepository implements PlayerRepositoryInterface
{
    private const COLUMNS = 'id, team_id, name, position, age, rating, value, is_listed, asking_price';

    /** Price a buyer pays (same rule as Player::price()). */
    private const PRICE = 'CASE WHEN team_id IS NOT NULL AND is_listed = 1 AND asking_price IS NOT NULL THEN asking_price ELSE value END';

    public function __construct(private readonly Database $db)
    {
    }

    /** Inside a transaction the row is locked (FOR UPDATE): the same player cannot be sold twice. */
    public function findById(int $id): ?Player
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM players WHERE id = ?' . $this->db->lock(), [$id]);

        return $row === null ? null : Player::fromArray($row);
    }

    public function findByTeam(int $teamId): array
    {
        return array_map(
            Player::fromArray(...),
            $this->db->all('SELECT ' . self::COLUMNS . ' FROM players WHERE team_id = ? ORDER BY id', [$teamId]),
        );
    }

    public function countByTeam(int $teamId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM players WHERE team_id = ?', [$teamId]);
    }

    public function all(): array
    {
        return array_map(Player::fromArray(...), $this->db->all('SELECT ' . self::COLUMNS . ' FROM players ORDER BY id'));
    }

    public function searchMarket(MarketSearch $search): MarketPage
    {
        $where = ['(team_id IS NULL OR is_listed = 1)'];
        $params = [];
        if ($search->excludeTeamId !== null) {
            $where[] = '(team_id IS NULL OR team_id <> :exclude)';
            $params['exclude'] = $search->excludeTeamId;
        }
        if ($search->name !== '') {
            $where[] = "name LIKE :name ESCAPE '!'";
            $params['name'] = '%' . strtr($search->name, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        if ($search->position !== null) {
            $where[] = 'position = :position';
            $params['position'] = $search->position->value;
        }
        if ($search->maxPrice !== null) {
            $where[] = '(' . self::PRICE . ') <= :max_price';
            $params['max_price'] = $search->maxPrice;
        }
        $condition = implode(' AND ', $where);

        $total = (int) $this->db->value("SELECT COUNT(*) FROM players WHERE $condition", $params);
        $rows = $this->db->all(
            'SELECT ' . self::COLUMNS . " FROM players WHERE $condition
             ORDER BY rating DESC, (" . self::PRICE . ') ASC, name COLLATE utf8mb4_bin ASC, id ASC
             LIMIT :limit OFFSET :offset',
            $params + ['limit' => $search->perPage, 'offset' => $search->offset()],
        );

        return new MarketPage(array_map(Player::fromArray(...), $rows), $total, max(1, $search->page), $search->perPage);
    }

    public function save(Player $player): Player
    {
        $params = [
            'team' => $player->teamId,
            'name' => $player->name,
            'position' => $player->position->value,
            'age' => $player->age,
            'rating' => $player->rating,
            'value' => $player->value,
            'listed' => $player->isListed ? 1 : 0,
            'asking' => $player->askingPrice,
        ];
        if ($player->id === 0) {
            $this->db->run(
                'INSERT INTO players (team_id, name, position, age, rating, value, is_listed, asking_price)
                 VALUES (:team, :name, :position, :age, :rating, :value, :listed, :asking)',
                $params,
            );
            $player->id = $this->db->lastId();
        } else {
            $this->db->run(
                'INSERT INTO players (id, team_id, name, position, age, rating, value, is_listed, asking_price)
                 VALUES (:id, :team, :name, :position, :age, :rating, :value, :listed, :asking)
                 ON DUPLICATE KEY UPDATE team_id = VALUES(team_id), name = VALUES(name), position = VALUES(position),
                     age = VALUES(age), rating = VALUES(rating), value = VALUES(value),
                     is_listed = VALUES(is_listed), asking_price = VALUES(asking_price)',
                $params + ['id' => $player->id],
            );
        }

        return $player;
    }
}
