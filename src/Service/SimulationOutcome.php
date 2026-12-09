<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\GoalEvent;
use App\Model\Lineup;

final class SimulationOutcome
{
    /**
     * @param list<GoalEvent> $events ordered by minute
     */
    public function __construct(
        public readonly int $homeGoals,
        public readonly int $awayGoals,
        public readonly array $events,
        public readonly Lineup $homeLineup,
        public readonly Lineup $awayLineup,
        public readonly float $homeExpectedGoals,
        public readonly float $awayExpectedGoals,
    ) {
    }
}
