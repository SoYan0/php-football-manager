<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\Random\SeededRandom;
use PHPUnit\Framework\TestCase;

/** NFR-06: deterministic randomness. */
final class SeededRandomTest extends TestCase
{
    public function testSameSeedGivesSameSequence(): void
    {
        $a = new SeededRandom(2026);
        $b = new SeededRandom(2026);
        for ($i = 0; $i < 100; $i++) {
            self::assertSame($a->int(1, 1000), $b->int(1, 1000));
            self::assertSame($a->float(), $b->float());
        }
    }

    public function testValuesStayInRange(): void
    {
        $random = new SeededRandom(1);
        for ($i = 0; $i < 1000; $i++) {
            $int = $random->int(3, 7);
            $float = $random->float();
            self::assertGreaterThanOrEqual(3, $int);
            self::assertLessThanOrEqual(7, $int);
            self::assertGreaterThanOrEqual(0.0, $float);
            self::assertLessThan(1.0, $float);
        }
    }
}
