<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\Fixture;
use App\Repository\FixtureRepositoryInterface;

final class JsonFixtureRepository implements FixtureRepositoryInterface
{
    private const COLLECTION = 'fixtures';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function findById(int $id): ?Fixture
    {
        foreach ($this->all() as $fixture) {
            if ($fixture->id === $id) {
                return $fixture;
            }
        }

        return null;
    }

    public function all(): array
    {
        $fixtures = array_map(Fixture::fromArray(...), $this->store->read(self::COLLECTION));
        usort($fixtures, static fn (Fixture $a, Fixture $b): int => [$a->week, $a->id] <=> [$b->week, $b->id]);

        return $fixtures;
    }

    public function findByWeek(int $week): array
    {
        return array_values(array_filter($this->all(), static fn (Fixture $f): bool => $f->week === $week));
    }

    public function replaceAll(array $fixtures): void
    {
        $this->store->write(self::COLLECTION, array_map(static fn (Fixture $f): array => $f->toArray(), $fixtures));
    }

    public function save(Fixture $fixture): void
    {
        $this->store->transactional(function () use ($fixture): void {
            $rows = $this->store->read(self::COLLECTION);
            $this->store->write(self::COLLECTION, IdGenerator::upsert($rows, $fixture->toArray()));
        });
    }

    public function deleteAll(): void
    {
        $this->store->write(self::COLLECTION, []);
    }
}
