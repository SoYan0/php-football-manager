<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\Fixture;
use App\Model\GoalEvent;
use App\Model\MatchResult;
use App\Model\TeamStrength;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Service\ClubStatsService;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;
use Tests\Support\UsesTempDataDir;

/** FR-28, FR-29: club and player statistics. */
final class ClubStatsServiceTest extends TestCase
{
    use UsesTempDataDir;

    public function testClubStatsFromThreeMatches(): void
    {
        $teams = $this->container->get(TeamRepositoryInterface::class);
        $players = $this->container->get(PlayerRepositoryInterface::class);
        $fixtures = $this->container->get(FixtureRepositoryInterface::class);
        $results = $this->container->get(ResultRepositoryInterface::class);
        foreach (['Alpha', 'Beta', 'Gamma'] as $name) {
            $teams->save(Factory::team(0, $name));
        }
        foreach ([1, 2, 3] as $teamId) {
            foreach (Factory::squad($teamId, 70, 0) as $p) {
                $p->id = 0;
                $players->save($p);
            }
        }
        $striker = $players->findByTeam(1)[15];
        $other = $players->findByTeam(1)[14];
        $s = new TeamStrength(70, 70, 70, 70);
        $matches = [
            // id, week, home, away, hg, ag, events (team 1 scorers)
            [1, 1, 1, 2, 3, 0, [[10, 1, $striker], [50, 1, $striker], [80, 1, $other]]],
            [2, 2, 3, 1, 1, 1, [[30, 1, $striker]]],
            [3, 3, 1, 3, 0, 2, []],
            [4, 4, 2, 1, 0, 0, []],   // not played: must be ignored
        ];
        $fixtures->replaceAll(array_map(static fn (array $m): Fixture => new Fixture($m[0], $m[1], $m[2], $m[3], $m[0] !== 4), $matches));
        foreach ($matches as [$id, , , , $hg, $ag, $events]) {
            if ($id === 4) {
                continue;
            }
            $goalEvents = array_map(static fn (array $e): GoalEvent => new GoalEvent($e[0], $e[1], $e[2]->id, $e[2]->name), $events);
            $results->save(new MatchResult($id, $hg, $ag, 1, '4-4-2', '4-4-2', $s, $s, $goalEvents, '2026-12-01T12:00:00+00:00'));
        }

        $stats = $this->container->get(ClubStatsService::class)->clubStats(1);

        self::assertSame(3, $stats['played']);
        self::assertSame(['won' => 1, 'drawn' => 0, 'lost' => 1, 'for' => 3, 'against' => 2], $stats['home']);
        self::assertSame(['won' => 0, 'drawn' => 1, 'lost' => 0, 'for' => 1, 'against' => 1], $stats['away']);
        self::assertSame(1.33, $stats['goals_per_match']);
        self::assertSame(1, $stats['clean_sheets']);
        self::assertSame(['fixture_id' => 1, 'opponent' => 'Beta', 'scored' => 3, 'conceded' => 0, 'home' => true], $stats['biggest_win']);
        self::assertSame(['player_id' => $striker->id, 'name' => $striker->name, 'goals' => 3], $stats['top_scorer']);
        self::assertSame(3, $this->container->get(ClubStatsService::class)->playerGoals($striker->id));
    }

    public function testClubWithoutMatchesHasEmptyStats(): void
    {
        $this->container->get(TeamRepositoryInterface::class)->save(Factory::team(0, 'Alpha'));
        $stats = $this->container->get(ClubStatsService::class)->clubStats(1);

        self::assertSame(0, $stats['played']);
        self::assertSame(0.0, $stats['goals_per_match']);
        self::assertNull($stats['biggest_win']);
        self::assertNull($stats['top_scorer']);
    }
}
