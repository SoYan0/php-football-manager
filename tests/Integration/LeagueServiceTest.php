<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\StandingRow;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Service\LeagueService;
use App\Service\Seeder;
use DomainException;
use PHPUnit\Framework\TestCase;
use Tests\Support\UsesTempDataDir;

/** FR-08 … FR-14 end to end with the JSON repositories. */
final class LeagueServiceTest extends TestCase
{
    use UsesTempDataDir;

    private function league(): LeagueService
    {
        $this->container->get(Seeder::class)->run(2026);

        return $this->container->get(LeagueService::class);
    }

    public function testSameSeedReproducesTheWholeSeason(): void
    {
        $league = $this->league();
        $league->generateSeason(42);
        $league->playRemaining();
        $first = $this->tableSignature($league->table());

        $league->reset();
        $league->generateSeason(42);
        $league->playRemaining();
        $second = $this->tableSignature($league->table());

        $league->reset();
        $league->generateSeason(43);
        $league->playRemaining();
        $other = $this->tableSignature($league->table());

        self::assertSame($first, $second, 'Seed 42 must always produce the same final table.');
        self::assertNotSame($first, $other);
    }

    public function testPlayNextWeekPlaysOneWeekAtATime(): void
    {
        $league = $this->league();
        $season = $league->generateSeason(7);
        self::assertSame(18, $season->totalWeeks);
        self::assertSame(1, $league->nextWeek());

        $results = $league->playNextWeek();
        self::assertCount(5, $results);
        self::assertSame(1, $league->currentWeek());
        self::assertSame(2, $league->nextWeek());

        foreach ($league->table() as $row) {
            self::assertSame(1, $row->played);
        }
    }

    public function testAPlayedFixtureIsNeverPlayedAgain(): void
    {
        $league = $this->league();
        $league->generateSeason(7);
        $weeks = $league->playRemaining();
        self::assertSame(18, $weeks);
        self::assertTrue($league->isFinished());
        self::assertCount(90, $this->container->get(ResultRepositoryInterface::class)->all());

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Sezon bitti');
        $league->playNextWeek();
    }

    public function testCannotRegenerateAfterMatchesWerePlayed(): void
    {
        $league = $this->league();
        $league->generateSeason(1);
        $league->playNextWeek();

        $this->expectException(DomainException::class);
        $league->generateSeason(2);
    }

    public function testResetRemovesFixturesAndResults(): void
    {
        $league = $this->league();
        $league->generateSeason(1);
        $league->playNextWeek();
        $league->reset();

        self::assertNull($league->season());
        self::assertSame([], $this->container->get(FixtureRepositoryInterface::class)->all());
        self::assertSame([], $this->container->get(ResultRepositoryInterface::class)->all());
    }

    public function testPlayingWithoutASeasonGivesAClearError(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Henüz sezon yok');
        $this->league()->playNextWeek();
    }

    public function testMatchSeedDependsOnSeasonAndFixture(): void
    {
        self::assertSame(LeagueService::matchSeed(42, 1), LeagueService::matchSeed(42, 1));
        self::assertNotSame(LeagueService::matchSeed(42, 1), LeagueService::matchSeed(42, 2));
        self::assertNotSame(LeagueService::matchSeed(42, 1), LeagueService::matchSeed(43, 1));
    }

    /**
     * @param list<StandingRow> $table
     */
    private function tableSignature(array $table): string
    {
        return implode('|', array_map(
            static fn (StandingRow $r): string => "{$r->teamId}:{$r->points()}:{$r->goalsFor}:{$r->goalsAgainst}",
            $table,
        ));
    }
}
