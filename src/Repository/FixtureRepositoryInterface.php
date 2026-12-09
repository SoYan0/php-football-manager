<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Fixture;

interface FixtureRepositoryInterface
{
    public function findById(int $id): ?Fixture;

    /** @return list<Fixture> ordered by week, then id */
    public function all(): array;

    /** @return list<Fixture> */
    public function findByWeek(int $week): array;

    /** @param list<Fixture> $fixtures */
    public function replaceAll(array $fixtures): void;

    public function save(Fixture $fixture): void;

    public function deleteAll(): void;
}
