<?php

declare(strict_types=1);

namespace App\Service\Formation;

use InvalidArgumentException;

/**
 * Looks up formation strategies by key.
 */
final class FormationRegistry
{
    public const DEFAULT = '4-4-2';

    /** @var array<string, FormationStrategyInterface> */
    private array $formations = [];

    /**
     * @param list<FormationStrategyInterface> $formations
     */
    public function __construct(array $formations)
    {
        foreach ($formations as $formation) {
            $slots = $formation->slots();
            if ($slots['DEF'] + $slots['MID'] + $slots['FWD'] !== 10) {
                throw new InvalidArgumentException('Formation ' . $formation->key() . ' must have 10 outfield slots.');
            }
            $this->formations[$formation->key()] = $formation;
        }
    }

    public static function withDefaults(): self
    {
        return new self([new Formation442(), new Formation433(), new Formation451(), new Formation532()]);
    }

    public function has(string $key): bool
    {
        return isset($this->formations[$key]);
    }

    public function get(string $key): FormationStrategyInterface
    {
        return $this->formations[$key]
            ?? throw new InvalidArgumentException('Unknown formation: ' . $key);
    }

    /**
     * @return array<string, FormationStrategyInterface>
     */
    public function all(): array
    {
        return $this->formations;
    }
}
