<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Very small dependency-injection container.
 * Each service is registered with a factory and created once (lazy singleton).
 */
final class Container
{
    /** @var array<string, callable(Container): object> */
    private array $factories = [];

    /** @var array<string, object> */
    private array $instances = [];

    /**
     * @param callable(Container): object $factory
     */
    public function set(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id]);
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (!isset($this->instances[$id])) {
            if (!isset($this->factories[$id])) {
                throw new RuntimeException('No service registered for ' . $id);
            }
            $this->instances[$id] = ($this->factories[$id])($this);
        }
        $instance = $this->instances[$id];
        if (!$instance instanceof $id) {
            throw new RuntimeException('Service ' . $id . ' has the wrong type.');
        }

        return $instance;
    }

    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }
}
