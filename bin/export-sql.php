<?php

declare(strict_types=1);

/**
 * Writes database/schema.sql (all migrations in one file) and database/seed.sql
 * (INSERT statements of the current demo data), for loading the database by hand
 * in phpMyAdmin or the mysql client without PHP scripts.
 *
 * Usage: php bin/export-sql.php      (run "composer seed" first)
 */

use App\Core\Config;
use App\Repository\Pdo\Database;
use App\Repository\Pdo\Migrator;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$config = Config::load($root);
$name = $config->get('DB_NAME');
$migrator = new Migrator($config, $root . '/database/migrations');

// schema.sql
$schema = "-- Futbol Menajerlik: veritabanı şemasının tamamı (database/migrations dosyalarından bin/export-sql.php ile üretildi).\n"
    . "-- Yükleme sırası: 1) schema.sql  2) seed.sql   (veya: composer db:migrate && composer seed)\n\n"
    . "CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "USE `$name`;\n\nSET FOREIGN_KEY_CHECKS = 0;\n"
    . "DROP TABLE IF EXISTS goal_events, results, fixtures, seasons, transfers, players, teams, users, schema_migrations;\n"
    . "SET FOREIGN_KEY_CHECKS = 1;\n\n";
$versions = [];
foreach ($migrator->files() as $file) {
    $schema .= trim((string) file_get_contents($file)) . "\n\n";
    $versions[] = basename($file, '.sql');
}
$schema .= "-- Bu dosyanın uyguladığı migration'lar (bin/migrate.php bunları tekrar çalıştırmaz).\n"
    . "CREATE TABLE schema_migrations (\n    version    VARCHAR(100) NOT NULL PRIMARY KEY,\n    applied_at DATETIME NOT NULL\n)"
    . " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n"
    . 'INSERT INTO schema_migrations (version, applied_at) VALUES '
    . implode(', ', array_map(static fn (string $v): string => "('$v', NOW())", $versions)) . ";\n";
file_put_contents($root . '/database/schema.sql', $schema);

// seed.sql
$db = Database::connect($config);
$pdo = $db->pdo();
$seed = "-- Futbol Menajerlik: örnek veri (\"composer seed\" verisinden bin/export-sql.php ile üretildi).\n"
    . "-- Önce schema.sql yüklenmelidir. Test hesapları: README.md.\n\n"
    . "USE `$name`;\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
foreach (['users', 'teams', 'players', 'seasons', 'fixtures', 'results', 'goal_events', 'transfers'] as $table) {
    $rows = $db->all("SELECT * FROM $table ORDER BY 1");
    $seed .= "TRUNCATE TABLE $table;\n";
    if ($rows === []) {
        continue;
    }
    $columns = implode(', ', array_keys($rows[0]));
    foreach (array_chunk($rows, 50) as $chunk) {
        $values = array_map(static function (array $row) use ($pdo): string {
            return '(' . implode(', ', array_map(
                static fn (mixed $v): string => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : (string) $pdo->quote((string) $v)),
                $row,
            )) . ')';
        }, $chunk);
        $seed .= "INSERT INTO $table ($columns) VALUES\n" . implode(",\n", $values) . ";\n";
    }
    $seed .= "\n";
}
$seed .= "SET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents($root . '/database/seed.sql', $seed);

echo "database/schema.sql and database/seed.sql written.\n";
