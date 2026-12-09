<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\Team;
use App\Repository\TeamRepositoryInterface;

final class JsonTeamRepository implements TeamRepositoryInterface
{
    private const COLLECTION = 'teams';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function findById(int $id): ?Team
    {
        foreach ($this->all() as $team) {
            if ($team->id === $id) {
                return $team;
            }
        }

        return null;
    }

    public function findByManager(int $userId): ?Team
    {
        foreach ($this->all() as $team) {
            if ($team->managerId === $userId) {
                return $team;
            }
        }

        return null;
    }

    public function all(): array
    {
        $teams = array_map(Team::fromArray(...), $this->store->read(self::COLLECTION));
        usort($teams, static fn (Team $a, Team $b): int => strcmp($a->name, $b->name));

        return $teams;
    }

    public function save(Team $team): Team
    {
        return $this->store->transactional(function () use ($team): Team {
            $rows = $this->store->read(self::COLLECTION);
            if ($team->id === 0) {
                $team->id = IdGenerator::next($rows);
            }
            $this->store->write(self::COLLECTION, IdGenerator::upsert($rows, $team->toArray()));

            return $team;
        });
    }
}
