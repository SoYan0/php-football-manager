<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Fixture;
use App\Model\MatchResult;
use App\Model\Season;
use App\Model\StandingRow;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\SeasonRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Service\Clock\ClockInterface;
use App\Service\Random\SeededRandom;
use DomainException;

/**
 * Season life cycle: generate fixtures, play weeks, reset (FR-08 … FR-14).
 */
final class LeagueService
{
    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
        private readonly FixtureRepositoryInterface $fixtures,
        private readonly ResultRepositoryInterface $results,
        private readonly SeasonRepositoryInterface $seasons,
        private readonly FixtureGenerator $generator,
        private readonly MatchSimulator $simulator,
        private readonly StandingsCalculator $standings,
        private readonly ClockInterface $clock,
    ) {
    }

    public function season(): ?Season
    {
        return $this->seasons->get();
    }

    /**
     * Creates a new fixture list. Refused while a season with played matches exists,
     * so results are never thrown away by accident (the admin must reset first).
     */
    public function generateSeason(int $seed): Season
    {
        if ($seed < 0 || $seed > 2_147_483_647) {
            throw new DomainException('The seed must be between 0 and 2147483647.');
        }

        return $this->tx->transactional(function () use ($seed): Season {
            if ($this->playedCount() > 0) {
                throw new DomainException('Matches have already been played. Reset the season first.');
            }
            $teamIds = array_map(static fn ($t): int => $t->id, $this->teams->all());
            sort($teamIds);
            $fixtures = $this->generator->generate($teamIds, new SeededRandom($seed));

            $season = new Season(
                $seed,
                FixtureGenerator::weeksFor(count($teamIds)),
                $this->clock->now()->format(DATE_ATOM),
            );
            $this->results->deleteAll();
            $this->fixtures->replaceAll($fixtures);
            $this->seasons->save($season);

            return $season;
        });
    }

    /**
     * Plays every fixture of the first week that still has unplayed matches.
     * The week is chosen inside the transaction (under the lock), so two
     * simultaneous clicks play two different weeks, never the same one twice.
     *
     * @return list<MatchResult>
     */
    public function playNextWeek(): array
    {
        return $this->tx->transactional(function (): array {
            $season = $this->requireSeason();
            $week = $this->nextWeek();
            if ($week === null) {
                throw new DomainException('The season is finished. Reset it to start a new one.');
            }
            $played = [];
            foreach ($this->fixtures->findByWeek($week) as $fixture) {
                if (!$fixture->played) {
                    $played[] = $this->playFixture($fixture, $season);
                }
            }

            return $played;
        });
    }

    /** Plays all remaining weeks; returns how many weeks were played. */
    public function playRemaining(): int
    {
        return $this->tx->transactional(function (): int {
            $this->requireSeason();
            $weeks = 0;
            while ($this->nextWeek() !== null) {
                $this->playNextWeek();
                $weeks++;
            }
            if ($weeks === 0) {
                throw new DomainException('The season is finished. Reset it to start a new one.');
            }

            return $weeks;
        });
    }

    public function reset(): void
    {
        $this->tx->transactional(function (): void {
            $this->results->deleteAll();
            $this->fixtures->deleteAll();
            $this->seasons->clear();
        });
    }

    /** First week with an unplayed fixture, or null when the season is over / not generated. */
    public function nextWeek(): ?int
    {
        foreach ($this->fixtures->all() as $fixture) {
            if (!$fixture->played) {
                return $fixture->week;
            }
        }

        return null;
    }

    /** Last completed week (0 before the first week). */
    public function currentWeek(): int
    {
        $last = 0;
        foreach ($this->fixtures->all() as $fixture) {
            if ($fixture->played) {
                $last = max($last, $fixture->week);
            }
        }

        return $last;
    }

    public function isFinished(): bool
    {
        return $this->seasons->get() !== null && $this->nextWeek() === null;
    }

    /**
     * @return list<StandingRow>
     */
    public function table(): array
    {
        return $this->standings->calculate($this->teams->all(), $this->fixtures->all(), $this->results->all());
    }

    /**
     * Seed of one match, derived from the season seed and the fixture id (FR-12).
     * crc32 spreads nearby inputs (42:1, 42:2, …) to unrelated numbers.
     */
    public static function matchSeed(int $seasonSeed, int $fixtureId): int
    {
        return crc32($seasonSeed . ':' . $fixtureId);
    }

    private function playFixture(Fixture $fixture, Season $season): MatchResult
    {
        $home = $this->teams->findById($fixture->homeTeamId)
            ?? throw new DomainException('Home team of fixture ' . $fixture->id . ' not found.');
        $away = $this->teams->findById($fixture->awayTeamId)
            ?? throw new DomainException('Away team of fixture ' . $fixture->id . ' not found.');

        $seed = self::matchSeed($season->seed, $fixture->id);
        $outcome = $this->simulator->simulate(
            $home,
            $this->players->findByTeam($home->id),
            $away,
            $this->players->findByTeam($away->id),
            $seed,
        );

        $result = new MatchResult(
            $fixture->id,
            $outcome->homeGoals,
            $outcome->awayGoals,
            $seed,
            $outcome->homeLineup->formation,
            $outcome->awayLineup->formation,
            $outcome->homeLineup->strength,
            $outcome->awayLineup->strength,
            $outcome->events,
            $this->clock->now()->format(DATE_ATOM),
        );
        $this->results->save($result);
        $fixture->played = true;
        $this->fixtures->save($fixture);

        return $result;
    }

    private function requireSeason(): Season
    {
        return $this->seasons->get()
            ?? throw new DomainException('No season yet. The admin must generate the fixtures first.');
    }

    private function playedCount(): int
    {
        return count(array_filter($this->fixtures->all(), static fn (Fixture $f): bool => $f->played));
    }
}
