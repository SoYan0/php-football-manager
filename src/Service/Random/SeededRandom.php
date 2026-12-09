<?php

declare(strict_types=1);

namespace App\Service\Random;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Seeded generator using the Mersenne Twister (the same algorithm as
 * mt_srand()/mt_rand()), but as an object: each instance has its own state,
 * so one match simulation cannot change the random numbers of another.
 * Same seed => same sequence of numbers.
 */
final class SeededRandom implements RandomGeneratorInterface
{
    private const FLOAT_STEPS = 1_000_000_000;

    private readonly Randomizer $randomizer;

    public function __construct(public readonly int $seed)
    {
        $this->randomizer = new Randomizer(new Mt19937($seed));
    }

    public function int(int $min, int $max): int
    {
        return $this->randomizer->getInt($min, $max);
    }

    public function float(): float
    {
        return $this->randomizer->getInt(0, self::FLOAT_STEPS - 1) / self::FLOAT_STEPS;
    }
}
