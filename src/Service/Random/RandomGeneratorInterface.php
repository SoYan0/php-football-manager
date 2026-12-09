<?php

declare(strict_types=1);

namespace App\Service\Random;

/**
 * Source of randomness. Services receive it instead of calling mt_rand()
 * directly, so tests can use a fixed seed (NFR-06).
 */
interface RandomGeneratorInterface
{
    /** Integer in [min, max], both inclusive. */
    public function int(int $min, int $max): int;

    /** Float in [0, 1). */
    public function float(): float;
}
