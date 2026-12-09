<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MatchResult;

interface ResultRepositoryInterface
{
    public function findByFixture(int $fixtureId): ?MatchResult;

    /** @return list<MatchResult> */
    public function all(): array;

    public function save(MatchResult $result): void;

    public function deleteAll(): void;
}
