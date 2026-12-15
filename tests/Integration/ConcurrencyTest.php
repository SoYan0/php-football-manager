<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\Position;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\LeagueService;
use App\Service\Seeder;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Factory;
use Tests\Support\UsesTempDataDir;

/**
 * NFR-04, FR-10, FR-18: race conditions. Each test starts real PHP processes at the
 * same moment (like two browsers clicking at once) and checks that the data is
 * still consistent. Runs on the JSON store (file lock) and on MySQL (row locks).
 */
final class ConcurrencyTest extends TestCase
{
    use UsesTempDataDir;

    public function testTwoClubsBuyingTheSamePlayerAtOnceOnlyOneGetsHim(): void
    {
        $teams = $this->container->get(TeamRepositoryInterface::class);
        $players = $this->container->get(PlayerRepositoryInterface::class);
        $buyerA = $teams->save(Factory::team(0, 'Buyer A', '4-4-2', 1_000_000));
        $buyerB = $teams->save(Factory::team(0, 'Buyer B', '4-4-2', 1_000_000));
        $star = $players->save(Factory::player(0, null, Position::Forward, 80, 'Free Star', 600_000));

        $outcomes = $this->runAtOnce([
            ['buy', (string) $buyerA->id, (string) $star->id],
            ['buy', (string) $buyerB->id, (string) $star->id],
        ]);

        self::assertSame(1, $this->countOk($outcomes), 'Exactly one purchase succeeds: ' . json_encode($outcomes));
        $owner = $players->findById($star->id)?->teamId;
        self::assertContains($owner, [$buyerA->id, $buyerB->id]);
        self::assertCount(1, $this->container->get(TransferRepositoryInterface::class)->all(), 'One transfer recorded.');

        $budgets = [$teams->findById($buyerA->id)?->budget, $teams->findById($buyerB->id)?->budget];
        sort($budgets);
        self::assertSame([400_000, 1_000_000], $budgets, 'Only the winner paid.');
    }

    public function testOneClubBuyingTwoPlayersAtOnceCannotOverspend(): void
    {
        $teams = $this->container->get(TeamRepositoryInterface::class);
        $players = $this->container->get(PlayerRepositoryInterface::class);
        $buyer = $teams->save(Factory::team(0, 'Small Budget', '4-4-2', 700_000));
        $first = $players->save(Factory::player(0, null, Position::Forward, 75, 'Free One', 500_000));
        $second = $players->save(Factory::player(0, null, Position::Forward, 75, 'Free Two', 500_000));

        $outcomes = $this->runAtOnce([
            ['buy', (string) $buyer->id, (string) $first->id],
            ['buy', (string) $buyer->id, (string) $second->id],
        ]);

        self::assertSame(1, $this->countOk($outcomes), 'The budget covers only one: ' . json_encode($outcomes));
        self::assertSame(200_000, $teams->findById($buyer->id)?->budget, 'The budget never goes below zero.');
        self::assertCount(1, $players->findByTeam($buyer->id));
    }

    public function testTwoPlayWeekClicksAtOncePlayTwoDifferentWeeks(): void
    {
        $this->container->get(Seeder::class)->run(2026);
        $league = $this->container->get(LeagueService::class);
        $league->generateSeason(42);

        $outcomes = $this->runAtOnce([['play-week'], ['play-week']]);

        self::assertSame(2, $this->countOk($outcomes), json_encode($outcomes) ?: '');
        $fixtures = $this->container->get(FixtureRepositoryInterface::class)->all();
        $played = array_values(array_filter($fixtures, static fn ($f): bool => $f->played));
        self::assertSame([1, 2], array_values(array_unique(array_map(static fn ($f): int => $f->week, $played))));
        self::assertCount(10, $played, 'Two weeks of 5 matches each.');
        self::assertCount(10, $this->container->get(ResultRepositoryInterface::class)->all(), 'No fixture has two results.');
        self::assertSame(3, $league->nextWeek());
    }

    /**
     * Starts one worker process per action, all at the same moment, and waits for them.
     *
     * @param list<list<string>> $actions
     * @return list<array{ok: bool, message: string}>
     */
    private function runAtOnce(array $actions): array
    {
        $root = dirname(__DIR__, 2);
        $storage = $this->usesMysql() ? 'mysql' : 'json';
        $startAt = (string) (microtime(true) + 1.0);
        $processes = [];
        foreach ($actions as $action) {
            $command = array_merge(
                [PHP_BINARY, $root . '/tests/Support/concurrency_worker.php', $storage, $this->dataDir, $startAt],
                $action,
            );
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (!is_resource($process)) {
                throw new RuntimeException('Could not start a worker process.');
            }
            $processes[] = [$process, $pipes];
        }

        $outcomes = [];
        foreach ($processes as [$process, $pipes]) {
            $out = (string) stream_get_contents($pipes[1]);
            $err = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            $decoded = json_decode(trim($out), true);
            if (!is_array($decoded)) {
                throw new RuntimeException("Worker failed: $out $err");
            }
            $outcomes[] = ['ok' => (bool) ($decoded['ok'] ?? false), 'message' => (string) ($decoded['message'] ?? '')];
        }

        return $outcomes;
    }

    /**
     * @param list<array{ok: bool, message: string}> $outcomes
     */
    private function countOk(array $outcomes): int
    {
        return count(array_filter($outcomes, static fn (array $o): bool => $o['ok']));
    }
}
