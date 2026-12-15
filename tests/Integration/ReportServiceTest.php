<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repository\FixtureRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Service\LeagueService;
use App\Service\ReportService;
use App\Service\Seeder;
use PHPUnit\Framework\TestCase;
use Tests\Support\UsesTempDataDir;

/**
 * FR-22: statistics. The reports come from SQL (JOIN / GROUP BY) on MySQL and from PHP
 * arrays on JSON; both are checked here against a simple recount of the results.
 */
final class ReportServiceTest extends TestCase
{
    use UsesTempDataDir;

    public function testEmptyLeagueGivesZerosAndNoBiggestWin(): void
    {
        $reports = $this->container->get(ReportService::class);

        self::assertSame([], $reports->topScorers());
        self::assertNull($reports->biggestWin());
        self::assertSame(0, $reports->summary()['matches']);
        self::assertSame(0.0, $reports->summary()['average']);
    }

    public function testReportsMatchARecountOfThePlayedMatches(): void
    {
        $this->container->get(Seeder::class)->run(7);
        $league = $this->container->get(LeagueService::class);
        $league->generateSeason(11);
        for ($i = 0; $i < 4; $i++) {
            $league->playNextWeek();
        }
        $results = $this->container->get(ResultRepositoryInterface::class)->all();
        $reports = $this->container->get(ReportService::class);

        // Totals
        $goals = 0;
        $home = $draw = $away = 0;
        $goalsByPlayer = [];
        foreach ($results as $r) {
            $goals += $r->homeGoals + $r->awayGoals;
            $r->homeGoals > $r->awayGoals ? $home++ : ($r->homeGoals === $r->awayGoals ? $draw++ : $away++);
            foreach ($r->events as $event) {
                $goalsByPlayer[$event->playerId] = ($goalsByPlayer[$event->playerId] ?? 0) + 1;
            }
        }
        $summary = $reports->summary();
        self::assertSame(20, $summary['matches']);
        self::assertSame($goals, $summary['goals']);
        self::assertSame([$home, $draw, $away], [$summary['home_wins'], $summary['draws'], $summary['away_wins']]);
        self::assertEqualsWithDelta(100.0, $summary['home_pct'] + $summary['draw_pct'] + $summary['away_pct'], 0.2);
        self::assertSame(round($goals / 20, 2), $summary['average']);

        // Top scorers: sorted by goals, counts match the events
        $scorers = $reports->topScorers(5);
        self::assertNotEmpty($scorers);
        self::assertLessThanOrEqual(5, count($scorers));
        self::assertSame(max([0, ...$goalsByPlayer]), $scorers[0]['goals']);
        foreach ($scorers as $i => $s) {
            self::assertSame($goalsByPlayer[$s['player_id']], $s['goals']);
            if ($i > 0) {
                self::assertLessThanOrEqual($scorers[$i - 1]['goals'], $s['goals']);
            }
        }

        // Biggest win: no played match has a larger margin
        $biggest = $reports->biggestWin();
        self::assertNotNull($biggest);
        $maxMargin = 0;
        foreach ($results as $r) {
            $maxMargin = max($maxMargin, abs($r->homeGoals - $r->awayGoals));
        }
        self::assertSame($maxMargin, abs($biggest['home_goals'] - $biggest['away_goals']));
        $fixture = $this->container->get(FixtureRepositoryInterface::class)->findById($biggest['fixture_id']);
        self::assertNotNull($fixture);
        self::assertSame($fixture->week, $biggest['week']);
    }
}
