<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Fixture;
use App\Model\MatchResult;
use App\Model\StandingRow;
use App\Model\TeamStrength;
use App\Service\StandingsCalculator;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;

/** FR-15, FR-16: league table and tie-breakers. */
final class StandingsCalculatorTest extends TestCase
{
    public function testPointsAreThreeForAWinOneForADraw(): void
    {
        $table = $this->table([[1, 2, 2, 0], [1, 3, 1, 1], [2, 3, 0, 1]]);
        $byId = $this->byId($table);

        self::assertSame(4, $byId[1]->points()); // W + D
        self::assertSame(4, $byId[3]->points()); // D + W
        self::assertSame(0, $byId[2]->points()); // L + L
        self::assertSame([1, 1, 0], [$byId[1]->won, $byId[1]->drawn, $byId[1]->lost]);
        self::assertSame([3, 1], [$byId[1]->goalsFor, $byId[1]->goalsAgainst]);
    }

    public function testGoalDifferenceBreaksAPointsTie(): void
    {
        // Team 1 and 2 both have 3 points; team 1 won 4-0, team 2 won 1-0.
        $table = $this->table([[1, 3, 4, 0], [2, 4, 1, 0]]);

        self::assertSame([1, 2], [$table[0]->teamId, $table[1]->teamId]);
        self::assertSame(4, $table[0]->goalDifference());
        self::assertSame(1, $table[1]->goalDifference());
    }

    public function testGoalsScoredBreakAPointsAndGoalDifferenceTie(): void
    {
        // Both on 3 points and +1 goal difference; team 2 scored more (3-2 vs 1-0).
        $table = $this->table([[1, 3, 1, 0], [2, 4, 3, 2]]);

        self::assertSame(2, $table[0]->teamId);
        self::assertSame(1, $table[1]->teamId);
    }

    public function testClubNameBreaksAFullTie(): void
    {
        $teams = [Factory::team(1, 'Zeta'), Factory::team(2, 'Alpha')];
        $table = (new StandingsCalculator())->calculate($teams, [new Fixture(1, 1, 1, 2, true)], [$this->makeResult(1, 1, 1)]);

        self::assertSame(['Alpha', 'Zeta'], [$table[0]->teamName, $table[1]->teamName]);
    }

    public function testUnplayedFixturesAndMissingResultsAreIgnored(): void
    {
        $teams = [Factory::team(1), Factory::team(2)];
        $fixtures = [new Fixture(1, 1, 1, 2, false), new Fixture(2, 2, 2, 1, true)];
        $table = (new StandingsCalculator())->calculate($teams, $fixtures, [$this->makeResult(1, 5, 0)]);

        foreach ($table as $row) {
            self::assertSame(0, $row->played);
        }
    }

    public function testTotalsAreConsistent(): void
    {
        $table = $this->table([[1, 2, 3, 1], [3, 4, 2, 2], [1, 3, 0, 1], [2, 4, 5, 4]]);
        $goalsFor = array_sum(array_map(static fn (StandingRow $r): int => $r->goalsFor, $table));
        $goalsAgainst = array_sum(array_map(static fn (StandingRow $r): int => $r->goalsAgainst, $table));

        self::assertSame($goalsFor, $goalsAgainst);
        self::assertSame(0, array_sum(array_map(static fn (StandingRow $r): int => $r->goalDifference(), $table)));
        self::assertSame(8, array_sum(array_map(static fn (StandingRow $r): int => $r->played, $table)));
    }

    public function testFormShowsTheLastFiveResultsInWeekOrder(): void
    {
        // Team 1 plays 6 matches, given out of order: weeks 6,1,2,3,4,5.
        $plan = [6 => [1, 2, 0], 1 => [1, 2, 0], 2 => [1, 3, 1], 3 => [1, 1, 1], 4 => [1, 2, 3], 5 => [2, 1, 0]];  // [home, homeGoals, awayGoals]
        $fixtures = [];
        $results = [];
        $id = 1;
        foreach ($plan as $week => [$home, $hg, $ag]) {
            $away = $home === 1 ? 2 : 1;
            $fixtures[] = new Fixture($id, $week, $home, $away, true);
            $results[] = $this->makeResult($id, $hg, $ag);
            $id++;
        }
        $rows = $this->byId((new StandingsCalculator())->calculate([Factory::team(1), Factory::team(2)], $fixtures, $results));

        // weeks 1..6 for team 1: W W D L L W  -> last five: W D L L W
        self::assertSame(['W', 'D', 'L', 'L', 'W'], $rows[1]->form);
        self::assertSame(['L', 'D', 'W', 'W', 'L'], $rows[2]->form);
        self::assertSame(['W', 'D', 'L', 'L', 'W'], $rows[1]->toArray(1)['form']);
    }

    /**
     * @param list<array{int, int, int, int}> $matches [home, away, homeGoals, awayGoals]
     * @return list<StandingRow>
     */
    private function table(array $matches): array
    {
        $ids = [];
        $fixtures = [];
        $results = [];
        foreach ($matches as $i => [$home, $away, $hg, $ag]) {
            $ids[$home] = $ids[$away] = true;
            $fixtures[] = new Fixture($i + 1, 1, $home, $away, true);
            $results[] = $this->makeResult($i + 1, $hg, $ag);
        }
        $teams = array_map(static fn (int $id) => Factory::team($id), array_keys($ids));

        return (new StandingsCalculator())->calculate($teams, $fixtures, $results);
    }

    private function makeResult(int $fixtureId, int $home, int $away): MatchResult
    {
        $s = new TeamStrength(70, 70, 70, 70);

        return new MatchResult($fixtureId, $home, $away, 1, '4-4-2', '4-4-2', $s, $s, [], '2026-01-01');
    }

    /**
     * @param list<StandingRow> $table
     * @return array<int, StandingRow>
     */
    private function byId(array $table): array
    {
        $map = [];
        foreach ($table as $row) {
            $map[$row->teamId] = $row;
        }

        return $map;
    }
}
