<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\Pdo\DatabaseProblem;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Setup mistakes must tell the user what to do. */
final class DatabaseProblemTest extends TestCase
{
    /** @return array<string, array{int, string}> */
    public static function problems(): array
    {
        return [
            'server not running' => [2002, 'DB_HOST'],
            'wrong password' => [1045, 'DB_PASS'],
            'database missing' => [1049, 'schema.sql'],
            'tables missing' => [1146, 'schema.sql'],
        ];
    }

    #[DataProvider('problems')]
    public function testExplainsSetupProblemsEvenWhenWrapped(int $code, string $hint): void
    {
        $pdo = new PDOException('driver text');
        $pdo->errorInfo = ['HY000', $code, 'driver text'];

        $message = DatabaseProblem::explain(new RuntimeException('wrapped', 0, $pdo));

        self::assertNotNull($message);
        self::assertStringContainsString($hint, $message);
        self::assertStringNotContainsString('driver text', $message);
    }

    public function testOtherErrorsAreNotExplained(): void
    {
        self::assertNull(DatabaseProblem::explain(new RuntimeException('bug')));
    }
}
