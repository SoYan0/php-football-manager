<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Model\Player;
use App\Model\Position;
use App\Model\Team;

/**
 * Builds test objects with readable defaults.
 */
final class Factory
{
    /**
     * A 16-player squad (2 GK, 5 DEF, 5 MID, 4 FWD), every player with the same rating.
     *
     * @return list<Player>
     */
    public static function squad(int $teamId, int $rating = 70, int $firstId = 1): array
    {
        $shape = ['GK' => 2, 'DEF' => 5, 'MID' => 5, 'FWD' => 4];
        $players = [];
        $id = $firstId;
        foreach ($shape as $position => $count) {
            for ($i = 0; $i < $count; $i++) {
                $players[] = self::player($id, $teamId, Position::from($position), $rating, "P$id");
                $id++;
            }
        }

        return $players;
    }

    public static function player(int $id, ?int $teamId, Position $position, int $rating = 70, ?string $name = null, int $value = 500_000): Player
    {
        return new Player($id, $teamId, $name ?? "Player $id", $position, 25, $rating, $value);
    }

    public static function team(int $id, string $name = '', string $formation = '4-4-2', int $budget = 1_000_000): Team
    {
        return new Team($id, $name === '' ? "Team $id" : $name, "T$id", 'City', $budget, $formation);
    }
}
