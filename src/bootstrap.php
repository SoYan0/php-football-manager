<?php

declare(strict_types=1);

/**
 * Builds the dependency-injection container.
 *
 * This is the ONLY place that knows Stage 2 uses JSON files. In Stage 3 the
 * Json*Repository factories are replaced by Pdo*Repository factories and
 * JsonStore by a PDO transaction manager; nothing else changes.
 */

use App\Core\Container;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\Json\JsonFixtureRepository;
use App\Repository\Json\JsonPlayerRepository;
use App\Repository\Json\JsonResultRepository;
use App\Repository\Json\JsonSeasonRepository;
use App\Repository\Json\JsonStore;
use App\Repository\Json\JsonTeamRepository;
use App\Repository\Json\JsonTransferRepository;
use App\Repository\Json\JsonUserRepository;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\SeasonRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Repository\TransferRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\AuthService;
use App\Service\Clock\ClockInterface;
use App\Service\Clock\SystemClock;
use App\Service\FixtureGenerator;
use App\Service\Formation\FormationRegistry;
use App\Service\LeagueService;
use App\Service\LineupSelector;
use App\Service\MatchSimulator;
use App\Service\ReportService;
use App\Service\Seeder;
use App\Service\StandingsCalculator;
use App\Service\TeamService;
use App\Service\TransferService;

return static function (string $dataDir): Container {
    $c = new Container();

    // Infrastructure
    $c->set(JsonStore::class, static fn () => new JsonStore($dataDir));
    $c->set(TransactionManagerInterface::class, static fn (Container $c) => $c->get(JsonStore::class));
    $c->set(ClockInterface::class, static fn () => new SystemClock());
    $c->set(Session::class, static fn () => new Session());
    $c->set(Csrf::class, static fn (Container $c) => new Csrf($c->get(Session::class)));
    $c->set(View::class, static fn () => new View(dirname(__DIR__) . '/views'));

    // Repositories (Stage 2: JSON)
    $c->set(UserRepositoryInterface::class, static fn (Container $c) => new JsonUserRepository($c->get(JsonStore::class)));
    $c->set(TeamRepositoryInterface::class, static fn (Container $c) => new JsonTeamRepository($c->get(JsonStore::class)));
    $c->set(PlayerRepositoryInterface::class, static fn (Container $c) => new JsonPlayerRepository($c->get(JsonStore::class)));
    $c->set(FixtureRepositoryInterface::class, static fn (Container $c) => new JsonFixtureRepository($c->get(JsonStore::class)));
    $c->set(ResultRepositoryInterface::class, static fn (Container $c) => new JsonResultRepository($c->get(JsonStore::class)));
    $c->set(TransferRepositoryInterface::class, static fn (Container $c) => new JsonTransferRepository($c->get(JsonStore::class)));
    $c->set(SeasonRepositoryInterface::class, static fn (Container $c) => new JsonSeasonRepository($c->get(JsonStore::class)));

    // Domain services
    $c->set(FormationRegistry::class, static fn () => FormationRegistry::withDefaults());
    $c->set(LineupSelector::class, static fn () => new LineupSelector());
    $c->set(FixtureGenerator::class, static fn () => new FixtureGenerator());
    $c->set(StandingsCalculator::class, static fn () => new StandingsCalculator());
    $c->set(MatchSimulator::class, static fn (Container $c) => new MatchSimulator(
        $c->get(FormationRegistry::class),
        $c->get(LineupSelector::class),
    ));
    $c->set(LeagueService::class, static fn (Container $c) => new LeagueService(
        $c->get(TransactionManagerInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(FixtureRepositoryInterface::class),
        $c->get(ResultRepositoryInterface::class),
        $c->get(SeasonRepositoryInterface::class),
        $c->get(FixtureGenerator::class),
        $c->get(MatchSimulator::class),
        $c->get(StandingsCalculator::class),
        $c->get(ClockInterface::class),
    ));
    $c->set(TransferService::class, static fn (Container $c) => new TransferService(
        $c->get(TransactionManagerInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(TransferRepositoryInterface::class),
        $c->get(ClockInterface::class),
    ));
    $c->set(AuthService::class, static fn (Container $c) => new AuthService(
        $c->get(TransactionManagerInterface::class),
        $c->get(UserRepositoryInterface::class),
        $c->get(ClockInterface::class),
    ));
    $c->set(TeamService::class, static fn (Container $c) => new TeamService(
        $c->get(TransactionManagerInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(FormationRegistry::class),
        $c->get(LineupSelector::class),
    ));
    $c->set(ReportService::class, static fn (Container $c) => new ReportService(
        $c->get(TeamRepositoryInterface::class),
        $c->get(FixtureRepositoryInterface::class),
        $c->get(ResultRepositoryInterface::class),
    ));
    $c->set(Seeder::class, static fn (Container $c) => new Seeder(
        $c->get(TransactionManagerInterface::class),
        $c->get(UserRepositoryInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(ClockInterface::class),
    ));

    return $c;
};
