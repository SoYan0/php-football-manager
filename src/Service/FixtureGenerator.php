<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Fixture;
use App\Service\Random\RandomGeneratorInterface;
use InvalidArgumentException;

/**
 * Double round-robin fixture generator using the circle method (FR-08).
 *
 * Team 0 stays fixed and the others rotate one place every round.
 * In each round position i plays position n-1-i, so every team plays once.
 * After n-1 rounds every pair has met once; the second half repeats the
 * first half with home and away swapped, so every pair meets exactly twice,
 * once at each ground. With an odd number of teams a "bye" (null) is added.
 *
 * Complexity: O(n^2) – optimal, because n(n-1) matches must be produced.
 */
final class FixtureGenerator
{
    /**
     * @param list<int> $teamIds
     * @param RandomGeneratorInterface|null $random when given, the team order is shuffled first (seeded)
     * @return list<Fixture>
     */
    public function generate(array $teamIds, ?RandomGeneratorInterface $random = null): array
    {
        if (count($teamIds) < 2) {
            throw new InvalidArgumentException('At least 2 teams are needed to generate fixtures.');
        }
        if (count(array_unique($teamIds)) !== count($teamIds)) {
            throw new InvalidArgumentException('Team ids must be unique.');
        }

        /** @var list<int|null> $slots */
        $slots = $random === null ? $teamIds : $this->shuffle($teamIds, $random);
        if (count($slots) % 2 === 1) {
            $slots[] = null; // bye
        }

        $n = count($slots);
        $rounds = $n - 1;
        $firstHalf = [];

        for ($round = 0; $round < $rounds; $round++) {
            for ($i = 0; $i < $n / 2; $i++) {
                $a = $slots[$i];
                $b = $slots[$n - 1 - $i];
                if ($a === null || $b === null) {
                    continue; // one team rests this week
                }
                // Alternate home/away so no team stays at home for many weeks in a row.
                $swap = $i === 0 ? $round % 2 === 1 : $i % 2 === 1;
                $firstHalf[] = $swap ? [$round + 1, $b, $a] : [$round + 1, $a, $b];
            }
            $slots = $this->rotate($slots);
        }

        $fixtures = [];
        $id = 1;
        foreach ($firstHalf as [$week, $home, $away]) {
            $fixtures[] = new Fixture($id++, $week, $home, $away);
        }
        foreach ($firstHalf as [$week, $home, $away]) {
            $fixtures[] = new Fixture($id++, $week + $rounds, $away, $home); // return leg
        }

        return $fixtures;
    }

    /** Number of weeks a season with this many teams has. */
    public static function weeksFor(int $teamCount): int
    {
        $n = $teamCount % 2 === 0 ? $teamCount : $teamCount + 1;

        return 2 * ($n - 1);
    }

    /**
     * Keeps the first element fixed and moves the last element to position 1.
     * [A, B, C, D, E, F] -> [A, F, B, C, D, E]
     *
     * @param list<int|null> $slots
     * @return list<int|null>
     */
    private function rotate(array $slots): array
    {
        $fixed = array_shift($slots);
        $last = array_pop($slots);

        return [$fixed, $last, ...$slots];
    }

    /**
     * Fisher–Yates shuffle driven by the seeded generator.
     *
     * @param list<int> $items
     * @return list<int>
     */
    private function shuffle(array $items, RandomGeneratorInterface $random): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $random->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return array_values($items);
    }
}
