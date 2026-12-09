<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Lineup;
use App\Model\Player;
use App\Model\Position;
use App\Model\TeamStrength;
use App\Service\Formation\FormationStrategyInterface;
use DomainException;

/**
 * Picks the best starting XI for a formation (FR-07).
 *
 * 1. Best goalkeeper in goal.
 * 2. Best players of each position fill that position's slots.
 * 3. Empty slots are filled by the best remaining outfield players, who play
 *    with a 15% rating penalty because they are out of position.
 * Complexity: O(n log n) for sorting the squad.
 */
final class LineupSelector
{
    public const OUT_OF_POSITION_FACTOR = 0.85;

    /**
     * @param list<Player> $squad
     */
    public function select(array $squad, FormationStrategyInterface $formation): Lineup
    {
        if (count($squad) < 11) {
            throw new DomainException(sprintf('A team needs at least 11 players, it has %d.', count($squad)));
        }

        // Best players first; ties broken by id so the result is always the same.
        usort($squad, static fn (Player $a, Player $b): int => [$b->rating, $a->id] <=> [$a->rating, $b->id]);

        $needed = ['GK' => 1] + $formation->slots();
        /** @var array<int, Position> $slots */
        $slots = [];
        $starters = [];
        $outOfPosition = [];

        // Natural positions first.
        foreach ($squad as $player) {
            $key = $player->position->value;
            if ($needed[$key] > 0) {
                $needed[$key]--;
                $slots[$player->id] = $player->position;
                $starters[] = $player;
            }
        }

        // Fill what is still empty with the best unused players (outfielders before goalkeepers).
        $unused = array_values(array_filter($squad, static fn (Player $p): bool => !isset($slots[$p->id])));
        usort($unused, static fn (Player $a, Player $b): int
            => [$a->position === Position::Goalkeeper, $b->rating, $a->id]
            <=> [$b->position === Position::Goalkeeper, $a->rating, $b->id]);

        foreach (['GK', 'DEF', 'MID', 'FWD'] as $key) {
            while ($needed[$key] > 0) {
                $player = array_shift($unused);
                if ($player === null) {
                    throw new DomainException('Not enough players to fill the formation.');
                }
                $needed[$key]--;
                $slots[$player->id] = Position::from($key);
                $starters[] = $player;
                $outOfPosition[] = $player->id;
            }
        }

        usort($starters, static fn (Player $a, Player $b): int
            => [$slots[$a->id]->order(), $b->rating] <=> [$slots[$b->id]->order(), $a->rating]);

        $strength = $formation->adjust($this->strength($starters, $slots, $outOfPosition));

        return new Lineup($formation->key(), $starters, $slots, $strength, $outOfPosition);
    }

    /**
     * Average effective rating per line.
     *
     * @param list<Player>         $starters
     * @param array<int, Position> $slots
     * @param list<int>            $outOfPosition
     */
    private function strength(array $starters, array $slots, array $outOfPosition): TeamStrength
    {
        $sum = ['GK' => 0.0, 'DEF' => 0.0, 'MID' => 0.0, 'FWD' => 0.0];
        $count = ['GK' => 0, 'DEF' => 0, 'MID' => 0, 'FWD' => 0];
        foreach ($starters as $player) {
            $key = $slots[$player->id]->value;
            $rating = (float) $player->rating;
            if (in_array($player->id, $outOfPosition, true)) {
                $rating *= self::OUT_OF_POSITION_FACTOR;
            }
            $sum[$key] += $rating;
            $count[$key]++;
        }
        $avg = static fn (string $k): float => $count[$k] > 0 ? $sum[$k] / $count[$k] : 0.0;

        return new TeamStrength($avg('GK'), $avg('DEF'), $avg('MID'), $avg('FWD'));
    }
}
