<?php

declare(strict_types=1);

/**
 * One "request" of a concurrency test, run as a separate PHP process.
 *
 * Usage: php concurrency_worker.php <storage> <dataDir> <startAt> <action> [args...]
 *   buy <teamId> <playerId>   TransferService::buy
 *   play-week                 LeagueService::playNextWeek
 *
 * Every process waits until <startAt> (microtime) so they really start together.
 * After reading the row it is about to change, the process pauses for HOLD_MS while
 * still inside the transaction. Without row locks the other process would read the
 * same old data during that pause and the test would see a double sale.
 * Prints one JSON line: {"ok": bool, "message": string}.
 */

use App\Core\Config;
use App\Core\Container;
use App\Model\MarketSearch;
use App\Model\MarketPage;
use App\Model\Player;
use App\Model\Season;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\SeasonRepositoryInterface;
use App\Service\LeagueService;
use App\Service\TransferService;

const HOLD_MS = 300;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

/** @var list<string> $argv */
[, $storage, $dataDir, $startAt, $action] = $argv;
$args = array_slice($argv, 5);

$config = Config::load($root);
$config = $config->with('STORAGE', $storage)->with('DB_NAME', $config->get('DB_TEST_NAME'));
/** @var callable(string, Config): Container $build */
$build = require $root . '/src/bootstrap.php';
$c = $build($dataDir, $config);

// Decorators that pause right after the locking read.
$players = $c->get(PlayerRepositoryInterface::class);
$c->set(PlayerRepositoryInterface::class, static fn () => new class ($players) implements PlayerRepositoryInterface {
    public function __construct(private readonly PlayerRepositoryInterface $inner)
    {
    }

    public function findById(int $id): ?Player
    {
        $player = $this->inner->findById($id);
        usleep(HOLD_MS * 1000);

        return $player;
    }

    public function findByTeam(int $teamId): array
    {
        return $this->inner->findByTeam($teamId);
    }

    public function countByTeam(int $teamId): int
    {
        return $this->inner->countByTeam($teamId);
    }

    public function all(): array
    {
        return $this->inner->all();
    }

    public function searchMarket(MarketSearch $search): MarketPage
    {
        return $this->inner->searchMarket($search);
    }

    public function save(Player $player): Player
    {
        return $this->inner->save($player);
    }

    public function delete(int $id): void
    {
        $this->inner->delete($id);
    }

    public function hasHistory(int $id): bool
    {
        return $this->inner->hasHistory($id);
    }
});
$seasons = $c->get(SeasonRepositoryInterface::class);
$c->set(SeasonRepositoryInterface::class, static fn () => new class ($seasons) implements SeasonRepositoryInterface {
    public function __construct(private readonly SeasonRepositoryInterface $inner)
    {
    }

    public function get(): ?Season
    {
        $season = $this->inner->get();
        usleep(HOLD_MS * 1000);

        return $season;
    }

    public function save(Season $season): void
    {
        $this->inner->save($season);
    }

    public function clear(): void
    {
        $this->inner->clear();
    }
});

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

try {
    $message = match ($action) {
        'buy' => 'bought by ' . $c->get(TransferService::class)->buy((int) $args[0], (int) $args[1])->toTeamId,
        'play-week' => 'played ' . count($c->get(LeagueService::class)->playNextWeek()) . ' matches',
        default => throw new InvalidArgumentException('Unknown action ' . $action),
    };
    echo json_encode(['ok' => true, 'message' => $message]), "\n";
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]), "\n";
}
