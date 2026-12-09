<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\Season;
use App\Repository\SeasonRepositoryInterface;

final class JsonSeasonRepository implements SeasonRepositoryInterface
{
    private const COLLECTION = 'season';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function get(): ?Season
    {
        $rows = $this->store->read(self::COLLECTION);

        return $rows === [] ? null : Season::fromArray($rows[0]);
    }

    public function save(Season $season): void
    {
        $this->store->write(self::COLLECTION, [$season->toArray()]);
    }

    public function clear(): void
    {
        $this->store->write(self::COLLECTION, []);
    }
}
