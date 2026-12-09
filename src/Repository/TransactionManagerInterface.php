<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Runs a unit of work atomically: either every change is saved or none.
 * Stage 2: JsonStore (file lock + buffered writes). Stage 3: PDO transaction.
 */
interface TransactionManagerInterface
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transactional(callable $work): mixed;
}
