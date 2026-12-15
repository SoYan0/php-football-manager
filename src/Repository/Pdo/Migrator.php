<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Config;
use PDO;
use RuntimeException;

/**
 * Applies database/migrations/*.sql in file-name order. Each applied file is
 * recorded in the schema_migrations table, so running it again only applies new files.
 */
final class Migrator
{
    public function __construct(
        private readonly Config $config,
        private readonly string $migrationsDir,
    ) {
    }

    /** Creates the database (utf8mb4) if it does not exist yet. */
    public function createDatabase(string $name): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new RuntimeException('Invalid database name: ' . $name);
        }
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $this->config->get('DB_HOST'), $this->config->get('DB_PORT')),
            $this->config->get('DB_USER'),
            $this->config->get('DB_PASS'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    /** Drops every table of the database (used by --fresh). */
    public function dropAllTables(Database $db): void
    {
        $tables = $db->all('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()');
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            $db->pdo()->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table['name']) . '`');
        }
        $db->pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * @return list<string> names of the files applied now
     */
    public function migrate(Database $db): array
    {
        $db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version    VARCHAR(100) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );
        $done = array_column($db->all('SELECT version FROM schema_migrations'), 'version');
        $applied = [];
        foreach ($this->files() as $file) {
            $version = basename($file, '.sql');
            if (in_array($version, $done, true)) {
                continue;
            }
            foreach (self::statements((string) file_get_contents($file)) as $sql) {
                $db->pdo()->exec($sql);       // DDL: MySQL commits it immediately
            }
            $db->run('INSERT INTO schema_migrations (version, applied_at) VALUES (?, NOW())', [$version]);
            $applied[] = $version;
        }

        return $applied;
    }

    /**
     * @return list<string>
     */
    public function files(): array
    {
        $files = glob($this->migrationsDir . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        return $files;
    }

    /**
     * Splits a migration file into statements (no stored procedures, so ";" at a line end is enough).
     *
     * @return list<string>
     */
    public static function statements(string $sql): array
    {
        $lines = array_filter(
            preg_split('/\R/', $sql) ?: [],
            static fn (string $line): bool => !str_starts_with(ltrim($line), '--'),
        );
        $parts = preg_split('/;\s*(\R|$)/', implode("\n", $lines)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $s): bool => $s !== ''));
    }
}
