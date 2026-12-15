<?php

declare(strict_types=1);

/**
 * Creates the MySQL database and applies database/migrations/*.sql.
 *
 * Usage:  php bin/migrate.php            apply new migrations
 *         php bin/migrate.php --fresh    drop every table, then apply all
 *         php bin/migrate.php --test     the same for the test database (DB_TEST_NAME)
 */

use App\Core\Config;
use App\Repository\Pdo\Database;
use App\Repository\Pdo\Migrator;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

/** @var list<string> $argv */
$args = array_slice($argv, 1);
$config = Config::load($root);
$name = in_array('--test', $args, true) ? $config->get('DB_TEST_NAME') : $config->get('DB_NAME');

try {
    $migrator = new Migrator($config, $root . '/database/migrations');
    $migrator->createDatabase($name);
    $db = Database::connect($config, $name);
    if (in_array('--fresh', $args, true)) {
        $migrator->dropAllTables($db);
        echo "'$name' veritabanındaki tüm tablolar silindi.\n";
    }
    $applied = $migrator->migrate($db);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration başarısız: ' . $e->getMessage() . "\n");
    exit(1);
}

echo $applied === []
    ? "'$name' veritabanı zaten güncel.\n"
    : "'$name' veritabanına uygulandı: " . implode(', ', $applied) . ".\n";
