<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Team;

interface TeamRepositoryInterface
{
    public function findById(int $id): ?Team;

    public function findByManager(int $userId): ?Team;

    /** @return list<Team> ordered by name */
    public function all(): array;

    public function save(Team $team): Team;
}
