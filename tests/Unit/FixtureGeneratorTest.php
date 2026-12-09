<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Fixture;
use App\Service\FixtureGenerator;
use App\Service\Random\SeededRandom;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** FR-08: double round-robin fixture generation. */
final class FixtureGeneratorTest extends TestCase
{
    /** @return array<string, array{int}> */
    public static function teamCounts(): array
    {
        return ['2 teams' => [2], '4 teams' => [4], '8 teams' => [8], '10 teams' => [10], '5 teams (odd)' => [5], '9 teams (odd)' => [9]];
    }

    #[DataProvider('teamCounts')]
    public function testEveryPairPlaysExactlyTwiceOnceAtEachGround(int $teams): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, $teams));

        $meetings = [];
        foreach ($fixtures as $f) {
            $meetings[$f->homeTeamId . '-' . $f->awayTeamId] = ($meetings[$f->homeTeamId . '-' . $f->awayTeamId] ?? 0) + 1;
        }
        for ($a = 1; $a <= $teams; $a++) {
            for ($b = 1; $b <= $teams; $b++) {
                if ($a !== $b) {
                    self::assertSame(1, $meetings["$a-$b"] ?? 0, "Team $a must host team $b exactly once.");
                }
            }
        }
        self::assertCount($teams * ($teams - 1), $fixtures);
    }

    #[DataProvider('teamCounts')]
    public function testNoTeamPlaysTwiceInTheSameWeek(int $teams): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, $teams));
        $seen = [];
        foreach ($fixtures as $f) {
            foreach ([$f->homeTeamId, $f->awayTeamId] as $team) {
                self::assertArrayNotHasKey($f->week . ':' . $team, $seen, "Team $team plays twice in week {$f->week}.");
                $seen[$f->week . ':' . $team] = true;
            }
        }
    }

    public function testEvenLeagueHasTwoTimesNMinusOneWeeksWithEveryTeamPlayingEachWeek(): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, 10));
        $byWeek = [];
        foreach ($fixtures as $f) {
            $byWeek[$f->week][] = $f;
        }

        self::assertCount(18, $byWeek);
        self::assertSame(18, FixtureGenerator::weeksFor(10));
        foreach ($byWeek as $week => $matches) {
            self::assertCount(5, $matches, "Week $week must have 5 matches.");
        }
    }

    public function testOddLeagueGivesEachTeamOneByePerHalf(): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, 5));
        $weeks = FixtureGenerator::weeksFor(5); // 5 teams + bye = 6 slots -> 10 weeks
        self::assertSame(10, $weeks);

        $games = array_fill(1, 5, 0);
        foreach ($fixtures as $f) {
            $games[$f->homeTeamId]++;
            $games[$f->awayTeamId]++;
        }
        // 10 weeks, 8 matches each -> exactly 2 weeks off (one bye per half).
        foreach ($games as $team => $count) {
            self::assertSame(8, $count, "Team $team must play 8 matches.");
        }
    }

    public function testSecondHalfMirrorsFirstHalfWithHomeAndAwaySwapped(): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, 6));
        $half = intdiv(count($fixtures), 2);
        for ($i = 0; $i < $half; $i++) {
            $first = $fixtures[$i];
            $second = $fixtures[$i + $half];
            self::assertSame($first->homeTeamId, $second->awayTeamId);
            self::assertSame($first->awayTeamId, $second->homeTeamId);
            self::assertSame($first->week + 5, $second->week);
        }
    }

    public function testSameSeedGivesSameFixturesAndDifferentSeedGivesDifferentOrder(): void
    {
        $generator = new FixtureGenerator();
        $a = $this->signature($generator->generate(range(1, 10), new SeededRandom(42)));
        $b = $this->signature($generator->generate(range(1, 10), new SeededRandom(42)));
        $c = $this->signature($generator->generate(range(1, 10), new SeededRandom(7)));

        self::assertSame($a, $b);
        self::assertNotSame($a, $c);
    }

    public function testHomeGamesAreBalanced(): void
    {
        $fixtures = (new FixtureGenerator())->generate(range(1, 10));
        $home = array_fill(1, 10, 0);
        foreach ($fixtures as $f) {
            $home[$f->homeTeamId]++;
        }
        foreach ($home as $count) {
            self::assertSame(9, $count); // 9 home + 9 away in an 18-week season
        }
    }

    public function testRejectsFewerThanTwoTeams(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new FixtureGenerator())->generate([1]);
    }

    public function testRejectsDuplicateTeamIds(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new FixtureGenerator())->generate([1, 2, 2, 3]);
    }

    /**
     * @param list<Fixture> $fixtures
     */
    private function signature(array $fixtures): string
    {
        return implode(',', array_map(static fn (Fixture $f): string => "{$f->week}:{$f->homeTeamId}-{$f->awayTeamId}", $fixtures));
    }
}
