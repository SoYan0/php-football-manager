<?php

declare(strict_types=1);

/**
 * Builds the dependency-injection container.
 *
 * This is the ONLY place that knows where the data is stored. STORAGE=mysql
 * (Stage 3) wires the Pdo*Repository classes and the PDO transaction manager;
 * STORAGE=json (Stage 2) wires the Json*Repository classes and JsonStore.
 * Services, controllers, views and tests are the same for both.
 */

use App\Core\Config;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\Json\JsonFixtureRepository;
use App\Repository\Json\JsonPlayerRepository;
use App\Repository\Json\JsonReportRepository;
use App\Repository\Json\JsonResultRepository;
use App\Repository\Json\JsonSeasonRepository;
use App\Repository\Json\JsonStore;
use App\Repository\Json\JsonTeamRepository;
use App\Repository\Json\JsonTransferRepository;
use App\Repository\Json\JsonUserRepository;
use App\Repository\Pdo\Database;
use App\Repository\Pdo\PdoFixtureRepository;
use App\Repository\Pdo\PdoPlayerRepository;
use App\Repository\Pdo\PdoReportRepository;
use App\Repository\Pdo\PdoResultRepository;
use App\Repository\Pdo\PdoSeasonRepository;
use App\Repository\Pdo\PdoTeamRepository;
use App\Repository\Pdo\PdoTransferRepository;
use App\Repository\Pdo\PdoUserRepository;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\SeasonRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Repository\TransferRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\AuthService;
use App\Service\Clock\ClockInterface;
use App\Service\Clock\SystemClock;
use App\Service\ClubStatsService;
use App\Service\DemoScenario;
use App\Service\FixtureGenerator;
use App\Service\Formation\FormationRegistry;
use App\Service\LeagueService;
use App\Service\LineupSelector;
use App\Service\MatchSimulator;
use App\Service\PlayerAdminService;
use App\Service\ReportService;
use App\Service\Seeder;
use App\Service\StandingsCalculator;
use App\Service\TeamService;
use App\Service\TransferService;

return static function (string $dataDir, ?Config $config = null): Container {
    $config ??= Config::load(dirname(__DIR__));
    $c = new Container();

    // Infrastructure
    $c->set(Config::class, static fn () => $config);
    $c->set(ClockInterface::class, static fn () => new SystemClock());
    $c->set(Session::class, static fn () => new Session());
    $c->set(Csrf::class, static fn (Container $c) => new Csrf($c->get(Session::class)));
    $c->set(View::class, static fn () => new View(dirname(__DIR__) . '/views'));
    $c->set(JsonStore::class, static fn () => new JsonStore($dataDir));
    $c->set(Database::class, static fn () => Database::connect($config));

    if ($config->storage() === 'mysql') {
        // Stage 3: PDO + MySQL
        $c->set(TransactionManagerInterface::class, static fn (Container $c) => $c->get(Database::class));
        $c->set(UserRepositoryInterface::class, static fn (Container $c) => new PdoUserRepository($c->get(Database::class)));
        $c->set(TeamRepositoryInterface::class, static fn (Container $c) => new PdoTeamRepository($c->get(Database::class)));
        $c->set(PlayerRepositoryInterface::class, static fn (Container $c) => new PdoPlayerRepository($c->get(Database::class)));
        $c->set(FixtureRepositoryInterface::class, static fn (Container $c) => new PdoFixtureRepository($c->get(Database::class)));
        $c->set(ResultRepositoryInterface::class, static fn (Container $c) => new PdoResultRepository($c->get(Database::class)));
        $c->set(TransferRepositoryInterface::class, static fn (Container $c) => new PdoTransferRepository($c->get(Database::class)));
        $c->set(SeasonRepositoryInterface::class, static fn (Container $c) => new PdoSeasonRepository($c->get(Database::class)));
        $c->set(ReportRepositoryInterface::class, static fn (Container $c) => new PdoReportRepository($c->get(Database::class)));
    } else {
        // Stage 2: JSON files in data/
        $c->set(TransactionManagerInterface::class, static fn (Container $c) => $c->get(JsonStore::class));
        $c->set(UserRepositoryInterface::class, static fn (Container $c) => new JsonUserRepository($c->get(JsonStore::class)));
        $c->set(TeamRepositoryInterface::class, static fn (Container $c) => new JsonTeamRepository($c->get(JsonStore::class)));
        $c->set(PlayerRepositoryInterface::class, static fn (Container $c) => new JsonPlayerRepository($c->get(JsonStore::class)));
        $c->set(FixtureRepositoryInterface::class, static fn (Container $c) => new JsonFixtureRepository($c->get(JsonStore::class)));
        $c->set(ResultRepositoryInterface::class, static fn (Container $c) => new JsonResultRepository($c->get(JsonStore::class)));
        $c->set(TransferRepositoryInterface::class, static fn (Container $c) => new JsonTransferRepository($c->get(JsonStore::class)));
        $c->set(SeasonRepositoryInterface::class, static fn (Container $c) => new JsonSeasonRepository($c->get(JsonStore::class)));
        $c->set(ReportRepositoryInterface::class, static fn (Container $c) => new JsonReportRepository(
            $c->get(TeamRepositoryInterface::class),
            $c->get(FixtureRepositoryInterface::class),
            $c->get(ResultRepositoryInterface::class),
        ));
    }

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
    $c->set(ReportService::class, static fn (Container $c) => new ReportService($c->get(ReportRepositoryInterface::class)));
    $c->set(Seeder::class, static fn (Container $c) => new Seeder(
        $c->get(TransactionManagerInterface::class),
        $c->get(UserRepositoryInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(ClockInterface::class),
    ));

    $c->set(ClubStatsService::class, static fn (Container $c) => new ClubStatsService(
        $c->get(TeamRepositoryInterface::class),
        $c->get(FixtureRepositoryInterface::class),
        $c->get(ResultRepositoryInterface::class),
    ));
    $c->set(PlayerAdminService::class, static fn (Container $c) => new PlayerAdminService(
        $c->get(TransactionManagerInterface::class),
        $c->get(PlayerRepositoryInterface::class),
        $c->get(TeamRepositoryInterface::class),
    ));
    $c->set(DemoScenario::class, static fn (Container $c) => new DemoScenario(
        $c->get(LeagueService::class),
        $c->get(TransferService::class),
        $c->get(UserRepositoryInterface::class),
        $c->get(TeamRepositoryInterface::class),
        $c->get(PlayerRepositoryInterface::class),
    ));

    return $c;
};
