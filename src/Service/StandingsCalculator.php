<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Fixture;
use App\Model\MatchResult;
use App\Model\StandingRow;
use App\Model\Team;

/**
 * Builds the league table (FR-15, FR-16).
 *
 * Fixtures are taken in week order so the "form" column (last 5 results, FR-27) is right.
 * One pass over the results accumulates the rows (O(m)), then usort orders them:
 * points desc, goal difference desc, goals for desc, team name asc (O(n log n)).
 */
final class StandingsCalculator
{
    /**
     * @param list<Team>        $teams
     * @param list<Fixture>     $fixtures
     * @param list<MatchResult> $results
     * @return list<StandingRow>
     */
    public function calculate(array $teams, array $fixtures, array $results): array
    {
        $rows = [];
        foreach ($teams as $team) {
            $rows[$team->id] = new StandingRow($team->id, $team->name);
        }

        $resultByFixture = [];
        foreach ($results as $result) {
            $resultByFixture[$result->fixtureId] = $result;
        }

        usort($fixtures, static fn (Fixture $a, Fixture $b): int => [$a->week, $a->id] <=> [$b->week, $b->id]);
        foreach ($fixtures as $fixture) {
            $result = $resultByFixture[$fixture->id] ?? null;
            if (!$fixture->played || $result === null) {
                continue;
            }
            if (!isset($rows[$fixture->homeTeamId], $rows[$fixture->awayTeamId])) {
                continue;
            }
            $rows[$fixture->homeTeamId]->addMatch($result->homeGoals, $result->awayGoals);
            $rows[$fixture->awayTeamId]->addMatch($result->awayGoals, $result->homeGoals);
        }

        $rows = array_values($rows);
        usort($rows, [self::class, 'compare']);

        return $rows;
    }

    /** Negative when $a ranks above $b. */
    public static function compare(StandingRow $a, StandingRow $b): int
    {
        return [$b->points(), $b->goalDifference(), $b->goalsFor, $a->teamName]
            <=> [$a->points(), $a->goalDifference(), $a->goalsFor, $b->teamName];
    }
}
