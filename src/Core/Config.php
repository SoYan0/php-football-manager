<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Application settings. Read from the `.env` file in the project root
 * (copy `.env.example`); real environment variables override the file.
 * Defaults match a fresh XAMPP/WAMP/Laragon install (root, empty password).
 */
final class Config
{
    private const DEFAULTS = [
        'STORAGE' => 'mysql',          // mysql (Stage 3) or json (Stage 2)
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306',
        'DB_NAME' => 'football_manager',
        'DB_TEST_NAME' => 'football_manager_test',
        'DB_USER' => 'root',
        'DB_PASS' => '',
    ];

    /**
     * @param array<string, string> $values
     */
    public function __construct(private readonly array $values = [])
    {
    }

    public static function load(string $root): self
    {
        $values = self::DEFAULTS;
        $file = $root . '/.env';
        if (is_file($file)) {
            foreach (self::parse((string) file_get_contents($file)) as $key => $value) {
                $values[$key] = $value;
            }
        }
        foreach (array_keys(self::DEFAULTS) as $key) {
            $env = getenv($key);
            if ($env !== false) {
                $values[$key] = $env;
            }
        }

        return new self($values);
    }

    /** Returns a copy with some values replaced (used by tests). */
    public function with(string $key, string $value): self
    {
        return new self([$key => $value] + $this->values);
    }

    public function get(string $key): string
    {
        return $this->values[$key] ?? self::DEFAULTS[$key] ?? throw new RuntimeException("Unknown setting: $key");
    }

    public function storage(): string
    {
        $storage = strtolower($this->get('STORAGE'));
        if (!in_array($storage, ['mysql', 'json'], true)) {
            throw new RuntimeException("STORAGE must be 'mysql' or 'json', got '$storage'.");
        }

        return $storage;
    }

    /**
     * Minimal .env parser: KEY=value lines, # comments, optional quotes.
     *
     * @return array<string, string>
     */
    public static function parse(string $text): array
    {
        $values = [];
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            $values[$key] = $value;
        }

        return $values;
    }
}
