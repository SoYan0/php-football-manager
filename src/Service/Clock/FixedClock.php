<?php

declare(strict_types=1);

namespace App\Service\Clock;

use DateTimeImmutable;

/** Clock that always returns the same time (used in tests). */
final class FixedClock implements ClockInterface
{
    public function __construct(private readonly DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
