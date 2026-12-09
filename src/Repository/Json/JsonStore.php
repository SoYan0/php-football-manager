<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\TransactionManagerInterface;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Stage 2 storage: one JSON file per collection ("table") in the data directory.
 *
 * Transactions (NFR-04):
 *  - an exclusive flock() on data/.lock serialises concurrent writers, so two
 *    requests cannot buy the same player or play the same week at the same time;
 *  - writes inside a transaction are buffered in memory and only written to disk
 *    when the outermost transaction finishes; if an exception is thrown they are
 *    discarded (rollback);
 *  - each file is written to a temp file and renamed, so readers never see a
 *    half-written file.
 */
final class JsonStore implements TransactionManagerInterface
{
    /** @var resource|null */
    private $lock = null;

    private int $depth = 0;

    /** @var array<string, list<array<string, mixed>>> buffered writes of the open transaction */
    private array $pending = [];

    public function __construct(private readonly string $dataDir)
    {
        if (!is_dir($dataDir) && !mkdir($dataDir, 0775, true) && !is_dir($dataDir)) {
            throw new RuntimeException('Cannot create data directory: ' . $dataDir);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $collection): array
    {
        if (array_key_exists($collection, $this->pending)) {
            return $this->pending[$collection];
        }
        $file = $this->path($collection);
        if (!is_file($file)) {
            return [];
        }
        $json = file_get_contents($file);
        if ($json === false || trim($json) === '') {
            return [];
        }
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("Data file '$collection.json' is corrupted: " . $e->getMessage(), 0, $e);
        }
        if (!is_array($data)) {
            throw new RuntimeException("Data file '$collection.json' must contain a JSON array.");
        }

        $rows = [];
        foreach ($data as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function write(string $collection, array $rows): void
    {
        $this->transactional(function () use ($collection, $rows): void {
            $this->pending[$collection] = $rows;
        });
    }

    public function transactional(callable $work): mixed
    {
        if ($this->depth === 0) {
            $this->acquireLock();
        }
        $this->depth++;
        try {
            $result = $work();
        } catch (Throwable $e) {
            $this->depth--;
            if ($this->depth === 0) {
                $this->pending = [];       // rollback
                $this->releaseLock();
            }
            throw $e;
        }
        $this->depth--;
        if ($this->depth === 0) {
            try {
                $this->commit();
            } finally {
                $this->releaseLock();
            }
        }

        return $result;
    }

    private function commit(): void
    {
        foreach ($this->pending as $collection => $rows) {
            $file = $this->path($collection);
            $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($tmp, $json . "\n") === false || !rename($tmp, $file)) {
                @unlink($tmp);
                throw new RuntimeException("Could not write data file '$collection.json'.");
            }
        }
        $this->pending = [];
    }

    private function acquireLock(): void
    {
        $handle = fopen($this->dataDir . '/.lock', 'c');
        if ($handle === false || !flock($handle, LOCK_EX)) {
            throw new RuntimeException('Could not lock the data directory.');
        }
        $this->lock = $handle;
    }

    private function releaseLock(): void
    {
        if ($this->lock !== null) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
            $this->lock = null;
        }
    }

    private function path(string $collection): string
    {
        if (preg_match('/^[a-z_]+$/', $collection) !== 1) {
            throw new RuntimeException('Invalid collection name: ' . $collection);
        }

        return $this->dataDir . '/' . $collection . '.json';
    }
}
