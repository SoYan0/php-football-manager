<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\GoalEvent;
use App\Model\TeamStrength;
use App\Service\Formation\FormationRegistry;
use App\Service\LineupSelector;
use App\Service\MatchSimulator;
use App\Service\Random\SeededRandom;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;

/** FR-11, FR-12: seeded probabilistic simulation. */
final class MatchSimulatorTest extends TestCase
{
    private MatchSimulator $simulator;

    protected function setUp(): void
    {
        $this->simulator = new MatchSimulator(FormationRegistry::withDefaults(), new LineupSelector());
    }

    public function testSameSeedGivesExactlyTheSameMatch(): void
    {
        $home = Factory::team(1);
        $away = Factory::team(2);
        $homeSquad = Factory::squad(1, 72, 1);
        $awaySquad = Factory::squad(2, 68, 100);

        $a = $this->simulator->simulate($home, $homeSquad, $away, $awaySquad, 12345);
        $b = $this->simulator->simulate($home, $homeSquad, $away, $awaySquad, 12345);

        self::assertSame([$a->homeGoals, $a->awayGoals], [$b->homeGoals, $b->awayGoals]);
        self::assertEquals($a->events, $b->events);
    }

    public function testDifferentSeedsProduceDifferentResults(): void
    {
        $scores = [];
        for ($seed = 1; $seed <= 30; $seed++) {
            $o = $this->simulator->simulate(Factory::team(1), Factory::squad(1, 70, 1), Factory::team(2), Factory::squad(2, 70, 100), $seed);
            $scores[$o->homeGoals . '-' . $o->awayGoals] = true;
        }
        self::assertGreaterThan(3, count($scores), 'Different seeds should give a variety of scores.');
    }

    public function testStrongerTeamWinsMostMatchesOverManySeeds(): void
    {
        $strongWins = 0;
        $weakWins = 0;
        for ($seed = 1; $seed <= 500; $seed++) {
            // The weaker side even has home advantage.
            $o = $this->simulator->simulate(Factory::team(1), Factory::squad(1, 58, 1), Factory::team(2), Factory::squad(2, 80, 100), $seed);
            if ($o->awayGoals > $o->homeGoals) {
                $strongWins++;
            } elseif ($o->homeGoals > $o->awayGoals) {
                $weakWins++;
            }
        }
        self::assertGreaterThan(3 * $weakWins, $strongWins);
    }

    public function testEventsMatchTheScoreAndAreOrderedByMinute(): void
    {
        for ($seed = 1; $seed <= 50; $seed++) {
            $o = $this->simulator->simulate(Factory::team(1), Factory::squad(1, 75, 1), Factory::team(2), Factory::squad(2, 65, 100), $seed);

            $home = array_filter($o->events, static fn (GoalEvent $e): bool => $e->teamId === 1);
            $away = array_filter($o->events, static fn (GoalEvent $e): bool => $e->teamId === 2);
            self::assertCount($o->homeGoals, $home);
            self::assertCount($o->awayGoals, $away);

            $previous = 0;
            foreach ($o->events as $event) {
                self::assertGreaterThanOrEqual(1, $event->minute);
                self::assertLessThanOrEqual(90, $event->minute);
                self::assertGreaterThanOrEqual($previous, $event->minute);
                $previous = $event->minute;
                $scorerTeam = $event->teamId === 1 ? $o->homeLineup : $o->awayLineup;
                self::assertContains($event->playerId, $scorerTeam->playerIds(), 'Scorer must be in the starting XI.');
            }
        }
    }

    public function testGoalkeepersNeverScore(): void
    {
        for ($seed = 1; $seed <= 200; $seed++) {
            $o = $this->simulator->simulate(Factory::team(1), Factory::squad(1, 80, 1), Factory::team(2), Factory::squad(2, 55, 100), $seed);
            foreach ($o->events as $event) {
                self::assertNotContains($event->playerId, [1, 2, 100, 101], 'Goalkeepers (ids 1, 2, 100, 101) must not score.');
            }
        }
    }

    public function testExpectedGoalsGrowWithAttackAndAreClamped(): void
    {
        $avg = new TeamStrength(70, 70, 70, 70);
        $strongAttack = new TeamStrength(70, 70, 80, 90);

        $base = MatchSimulator::expectedGoals($avg, $avg, 1.0);
        self::assertEqualsWithDelta(MatchSimulator::BASE_GOALS, $base, 0.0001, 'Equal teams on neutral ground get the base rate.');
        self::assertGreaterThan($base, MatchSimulator::expectedGoals($avg, $avg, MatchSimulator::HOME_ADVANTAGE));
        self::assertGreaterThan($base, MatchSimulator::expectedGoals($strongAttack, $avg, 1.0));
        self::assertSame(MatchSimulator::MAX_LAMBDA, MatchSimulator::expectedGoals(new TeamStrength(99, 99, 99, 99), new TeamStrength(20, 20, 20, 20), 1.0));
        self::assertSame(MatchSimulator::MIN_LAMBDA, MatchSimulator::expectedGoals(new TeamStrength(20, 20, 20, 20), new TeamStrength(99, 99, 99, 99), 1.0));
    }

    public function testPoissonSampleMeanIsCloseToLambda(): void
    {
        $random = new SeededRandom(99);
        $total = 0;
        $samples = 5000;
        for ($i = 0; $i < $samples; $i++) {
            $total += MatchSimulator::poisson(1.5, $random);
        }
        self::assertEqualsWithDelta(1.5, $total / $samples, 0.08);
    }
}
