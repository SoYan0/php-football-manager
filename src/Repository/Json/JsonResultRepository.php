<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\MatchResult;
use App\Repository\ResultRepositoryInterface;

final class JsonResultRepository implements ResultRepositoryInterface
{
    private const COLLECTION = 'results';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function findByFixture(int $fixtureId): ?MatchResult
    {
        foreach ($this->all() as $result) {
            if ($result->fixtureId === $fixtureId) {
                return $result;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_map(MatchResult::fromArray(...), $this->store->read(self::COLLECTION));
    }

    public function save(MatchResult $result): void
    {
        $this->store->transactional(function () use ($result): void {
            $rows = $this->store->read(self::COLLECTION);
            $this->store->write(self::COLLECTION, IdGenerator::upsert($rows, $result->toArray(), 'fixture_id'));
        });
    }

    public function deleteAll(): void
    {
        $this->store->write(self::COLLECTION, []);
    }
}
