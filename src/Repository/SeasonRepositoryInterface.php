<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Season;

interface SeasonRepositoryInterface
{
    public function get(): ?Season;

    public function save(Season $season): void;

    public function clear(): void;
}
