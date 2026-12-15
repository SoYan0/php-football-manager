<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Config;
use App\Repository\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Throwable;

/**
 * Stage 3 storage: one PDO connection to MySQL/MariaDB.
 *
 * Transactions (NFR-04):
 *  - transactional() opens a database transaction; nested calls join the outer one;
 *  - inside a transaction, repositories read the rows they are going to change with
 *    SELECT … FOR UPDATE (see lock()), so a second request waits until the first commits
 *    and then sees the new data (e.g. the player has already been sold);
 *  - the session uses READ COMMITTED, so every read inside the transaction sees the
 *    latest committed data (no stale snapshot after waiting for a lock);
 *  - if MySQL reports a deadlock (1213) or a lock wait timeout (1205), the whole unit
 *    of work is rolled back and retried, at most 3 times.
 * Every query uses prepared statements with bound parameters.
 */
final class Database implements TransactionManagerInterface
{
    private const MAX_ATTEMPTS = 3;
    private const RETRYABLE = [1205, 1213];

    private int $depth = 0;
    private readonly DateTimeZone $zone;

    public function __construct(private readonly PDO $pdo)
    {
        $this->zone = new DateTimeZone(date_default_timezone_get());
    }

    public static function connect(Config $config, ?string $database = null): self
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config->get('DB_HOST'),
            $config->get('DB_PORT'),
            $database ?? $config->get('DB_NAME'),
        );
        try {
            $pdo = new PDO($dsn, $config->get('DB_USER'), $config->get('DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Cannot connect to the database. Check DB_* in .env and run "composer db:migrate". (' . $e->getMessage() . ')',
                0,
                $e,
            );
        }
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');

        return new self($pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function transactional(callable $work): mixed
    {
        if ($this->depth > 0) {
            return $work();         // join the transaction that is already open
        }

        for ($attempt = 1; ; $attempt++) {
            $this->pdo->beginTransaction();
            $this->depth = 1;
            try {
                $result = $work();
                $this->pdo->commit();
                $this->depth = 0;

                return $result;
            } catch (Throwable $e) {
                $this->depth = 0;
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                if ($attempt < self::MAX_ATTEMPTS && self::isRetryable($e)) {
                    usleep(random_int(5_000, 50_000));
                    continue;
                }
                throw $e;
            }
        }
    }

    public function inTransaction(): bool
    {
        return $this->depth > 0;
    }

    /** " FOR UPDATE" inside a transaction (row lock), nothing outside one. */
    public function lock(): string
    {
        return $this->inTransaction() ? ' FOR UPDATE' : '';
    }

    /**
     * @param array<string|int, mixed> $params
     */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }
        $statement->execute();

        return $statement;
    }

    /**
     * @param array<string|int, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function all(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->run($sql, $params)->fetchAll();

        return $rows;
    }

    /**
     * @param array<string|int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        /** @var array<string, mixed>|null */
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string|int, mixed> $params
     */
    public function value(string $sql, array $params = []): mixed
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    public function lastId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /** ISO-8601 string from the models → MySQL DATETIME in the application time zone. */
    public function toDateTime(string $iso): string
    {
        return (new DateTimeImmutable($iso))->setTimezone($this->zone)->format('Y-m-d H:i:s');
    }

    /** MySQL DATETIME → ISO-8601 string used by the models. */
    public function fromDateTime(mixed $value): string
    {
        return (new DateTimeImmutable(is_string($value) ? $value : 'now', $this->zone))->format(DATE_ATOM);
    }

    /** Empties every application table (seed script and tests). */
    public function truncateAll(): void
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach (['goal_events', 'results', 'fixtures', 'seasons', 'transfers', 'players', 'teams', 'users'] as $table) {
                $this->pdo->exec('TRUNCATE TABLE ' . $table);
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    private static function isRetryable(Throwable $e): bool
    {
        return $e instanceof PDOException
            && in_array((int) ($e->errorInfo[1] ?? 0), self::RETRYABLE, true);
    }
}
