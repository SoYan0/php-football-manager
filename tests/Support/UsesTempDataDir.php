<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Container;
use App\Service\Clock\ClockInterface;
use App\Service\Clock\FixedClock;
use DateTimeImmutable;

/**
 * Gives an integration test its own empty data directory and a container
 * wired exactly like the real application (with a fixed clock).
 */
trait UsesTempDataDir
{
    private string $dataDir;
    private Container $container;

    protected function setUp(): void
    {
        $this->dataDir = sys_get_temp_dir() . '/fm-test-' . bin2hex(random_bytes(6));
        /** @var callable(string): Container $build */
        $build = require dirname(__DIR__, 2) . '/src/bootstrap.php';
        $this->container = $build($this->dataDir);
        $this->container->set(ClockInterface::class, static fn () => new FixedClock(new DateTimeImmutable('2026-12-09 12:00:00')));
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
}
