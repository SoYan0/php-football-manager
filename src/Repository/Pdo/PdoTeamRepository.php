<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\Team;
use App\Repository\TeamRepositoryInterface;

final class PdoTeamRepository implements TeamRepositoryInterface
{
    private const COLUMNS = 'id, name, short_name, city, budget, formation, manager_id';

    public function __construct(private readonly Database $db)
    {
    }

    /** Inside a transaction the row is locked (FOR UPDATE): budgets cannot be changed by two requests at once. */
    public function findById(int $id): ?Team
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM teams WHERE id = ?' . $this->db->lock(), [$id]);

        return $row === null ? null : Team::fromArray($row);
    }

    public function findByManager(int $userId): ?Team
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM teams WHERE manager_id = ?' . $this->db->lock(), [$userId]);

        return $row === null ? null : Team::fromArray($row);
    }

    public function all(): array
    {
        return array_map(
            Team::fromArray(...),
            $this->db->all('SELECT ' . self::COLUMNS . ' FROM teams ORDER BY name COLLATE utf8mb4_bin'),
        );
    }

    public function save(Team $team): Team
    {
        $params = [
            'name' => $team->name,
            'short' => $team->shortName,
            'city' => $team->city,
            'budget' => $team->budget,
            'formation' => $team->formation,
            'manager' => $team->managerId,
        ];
        if ($team->id === 0) {
            $this->db->run(
                'INSERT INTO teams (name, short_name, city, budget, formation, manager_id)
                 VALUES (:name, :short, :city, :budget, :formation, :manager)',
                $params,
            );
            $team->id = $this->db->lastId();
        } else {
            $this->db->run(
                'INSERT INTO teams (id, name, short_name, city, budget, formation, manager_id)
                 VALUES (:id, :name, :short, :city, :budget, :formation, :manager)
                 ON DUPLICATE KEY UPDATE name = VALUES(name), short_name = VALUES(short_name), city = VALUES(city),
                     budget = VALUES(budget), formation = VALUES(formation), manager_id = VALUES(manager_id)',
                $params + ['id' => $team->id],
            );
        }

        return $team;
    }
}
