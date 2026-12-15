<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Config;
use App\Core\Container;
use App\Repository\Pdo\Database;
use App\Repository\Pdo\Migrator;
use App\Service\Clock\ClockInterface;
use App\Service\Clock\FixedClock;
use DateTimeImmutable;

/**
 * Gives an integration test an empty data store and a container wired exactly
 * like the real application (with a fixed clock).
 *
 * The storage comes from the TEST_STORAGE environment variable:
 *   composer test         → json  (a new temp directory per test)
 *   composer test:mysql   → mysql (the DB_TEST_NAME database, emptied before every test)
 * The tests themselves are the same for both: only the repositories change.
 */
trait UsesTempDataDir
{
    private string $dataDir;
    private Container $container;
    private static bool $mysqlMigrated = false;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $this->dataDir = sys_get_temp_dir() . '/fm-test-' . bin2hex(random_bytes(6));
        $config = self::testConfig($root);

        /** @var callable(string, Config): Container $build */
        $build = require $root . '/src/bootstrap.php';
        $this->container = $build($this->dataDir, $config);
        $this->container->set(ClockInterface::class, static fn () => new FixedClock(new DateTimeImmutable('2026-12-09 12:00:00')));

        if ($config->storage() === 'mysql') {
            if (!self::$mysqlMigrated) {
                $migrator = new Migrator($config, $root . '/database/migrations');
                $migrator->createDatabase($config->get('DB_NAME'));
                $migrator->migrate($this->container->get(Database::class));
                self::$mysqlMigrated = true;
            }
            $this->container->get(Database::class)->truncateAll();
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dataDir . '/{,.}*', GLOB_BRACE) ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        @rmdir($this->dataDir);
    }

    protected static function testConfig(string $root): Config
    {
        $config = Config::load($root);
        $storage = getenv('TEST_STORAGE') === 'mysql' ? 'mysql' : 'json';

        return $config->with('STORAGE', $storage)->with('DB_NAME', $config->get('DB_TEST_NAME'));
    }

    protected function usesMysql(): bool
    {
        return $this->container->get(Config::class)->storage() === 'mysql';
    }
}
