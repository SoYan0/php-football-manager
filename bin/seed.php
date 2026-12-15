<?php

declare(strict_types=1);

/**
 * Empties the data and loads the demo data (MySQL or JSON, depending on STORAGE in .env).
 *
 * Usage: php bin/seed.php [seed] [--empty-season]
 *   seed            random seed for players and budgets (default 2026)
 *   --empty-season  only clubs and players; no season, matches or transfers
 */

use App\Core\Config;
use App\Core\Container;
use App\Repository\Pdo\Database;
use App\Service\DemoScenario;
use App\Service\Seeder;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

/** @var list<string> $argv */
$args = array_slice($argv, 1);
$seed = 2026;
foreach ($args as $arg) {
    if (ctype_digit($arg)) {
        $seed = (int) $arg;
    }
}
$config = Config::load($root);
$dataDir = $root . '/data';

/** @var callable(string, Config): Container $build */
$build = require $root . '/src/bootstrap.php';
$container = $build($dataDir, $config);

try {
    if ($config->storage() === 'mysql') {
        $container->get(Database::class)->truncateAll();
        $target = "MySQL veritabanı '" . $config->get('DB_NAME') . "'";
    } else {
        foreach (glob($dataDir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        $target = 'data/ (JSON)';
    }
    $container->get(Seeder::class)->run($seed);
    $story = in_array('--empty-season', $args, true) ? [] : $container->get(DemoScenario::class)->run();
} catch (Throwable $e) {
    fwrite(STDERR, 'Örnek veri yüklenemedi: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Örnek veri yüklendi: $target (tohum $seed).\n";
foreach ($story as $line) {
    echo "  - $line\n";
}
echo "\nTest hesapları:\n";
foreach (Seeder::ACCOUNTS as [$role, $email, $password]) {
    printf("  %-8s %-26s %s\n", $role, $email, $password);
}
