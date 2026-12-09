<?php

declare(strict_types=1);

namespace App\Repository\Json;

/**
 * Helpers that play the role of AUTO_INCREMENT and INSERT/UPDATE for JSON rows.
 */
final class IdGenerator
{
    /**
     * @param list<array<string, mixed>> $rows
     */
    public static function next(array $rows, string $key = 'id'): int
    {
        $max = 0;
        foreach ($rows as $row) {
            $id = $row[$key] ?? 0;
            if (is_int($id) && $id > $max) {
                $max = $id;
            }
        }

        return $max + 1;
    }

    /**
     * Replaces the row with the same key value, or appends it.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $new
     * @return list<array<string, mixed>>
     */
    public static function upsert(array $rows, array $new, string $key = 'id'): array
    {
        foreach ($rows as $i => $row) {
            if (($row[$key] ?? null) === $new[$key]) {
                $rows[$i] = $new;

                return $rows;
            }
        }
        $rows[] = $new;

        return $rows;
    }
}
