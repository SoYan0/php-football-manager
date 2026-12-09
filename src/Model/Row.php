<?php

declare(strict_types=1);

namespace App\Model;

use UnexpectedValueException;

/**
 * Reads typed values from an associative array decoded from JSON
 * (later: from a PDO row). Fails loudly when stored data is malformed.
 */
final class Row
{
    /**
     * @param array<mixed> $row
     */
    public function __construct(private readonly array $row)
    {
    }

    public function int(string $key): int
    {
        $value = $this->row[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && is_numeric($value)) {
            return (int) $value;
        }
        throw new UnexpectedValueException("Field '$key' must be an integer.");
    }

    public function nullableInt(string $key): ?int
    {
        return ($this->row[$key] ?? null) === null ? null : $this->int($key);
    }

    public function float(string $key): float
    {
        $value = $this->row[$key] ?? null;
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }
        throw new UnexpectedValueException("Field '$key' must be a number.");
    }

    public function string(string $key): string
    {
        $value = $this->row[$key] ?? null;
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        throw new UnexpectedValueException("Field '$key' must be a string.");
    }

    public function nullableString(string $key): ?string
    {
        return ($this->row[$key] ?? null) === null ? null : $this->string($key);
    }

    public function bool(string $key): bool
    {
        $value = $this->row[$key] ?? false;

        return $value === true || $value === 1 || $value === '1';
    }

    /**
     * @return array<mixed>
     */
    public function array(string $key): array
    {
        $value = $this->row[$key] ?? [];
        if (!is_array($value)) {
            throw new UnexpectedValueException("Field '$key' must be an array.");
        }

        return $value;
    }
}
