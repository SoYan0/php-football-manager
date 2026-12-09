<?php

declare(strict_types=1);

namespace App\Model;

/**
 * A starting XI chosen for a formation, with its computed strength.
 */
final class Lineup
{
    /**
     * @param list<Player>         $players       the 11 starters
     * @param array<int, Position> $slots         player id => position the player plays in this match
     * @param list<int>            $outOfPosition ids of players playing out of their natural position
     */
    public function __construct(
        public readonly string $formation,
        public readonly array $players,
        public readonly array $slots,
        public readonly TeamStrength $strength,
        public readonly array $outOfPosition = [],
    ) {
    }

    public function slotOf(Player $player): Position
    {
        return $this->slots[$player->id] ?? $player->position;
    }

    /**
     * @return list<int>
     */
    public function playerIds(): array
    {
        return array_map(static fn (Player $p): int => $p->id, $this->players);
    }
}
