<?php

declare(strict_types=1);

/**
 * Resets the JSON data and loads the demo data.
 * Usage: php bin/seed.php [seed]
 */

use App\Core\Container;
use App\Service\Seeder;

require dirname(__DIR__) . '/vendor/autoload.php';

$dataDir = dirname(__DIR__) . '/data';
$seed = isset($argv[1]) && ctype_digit($argv[1]) ? (int) $argv[1] : 2026;

foreach (glob($dataDir . '/*.json') ?: [] as $file) {
    unlink($file);
}

/** @var callable(string): Container $build */
$build = require dirname(__DIR__) . '/src/bootstrap.php';
$build($dataDir)->get(Seeder::class)->run($seed);

echo "Demo data created in data/ (seed $seed).\n";
echo 'Admin:   ' . Seeder::ADMIN_EMAIL . ' / ' . Seeder::ADMIN_PASSWORD . "\n";
echo 'Manager: ' . Seeder::MANAGER_EMAIL . ' / ' . Seeder::MANAGER_PASSWORD . "\n";
