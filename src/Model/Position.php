<?php

declare(strict_types=1);

namespace App\Model;

enum Position: string
{
    case Goalkeeper = 'GK';
    case Defender = 'DEF';
    case Midfielder = 'MID';
    case Forward = 'FWD';

    public function label(): string
    {
        return match ($this) {
            self::Goalkeeper => 'Goalkeeper',
            self::Defender => 'Defender',
            self::Midfielder => 'Midfielder',
            self::Forward => 'Forward',
        };
    }

    /** Display / sort order in squad lists. */
    public function order(): int
    {
        return match ($this) {
            self::Goalkeeper => 0,
            self::Defender => 1,
            self::Midfielder => 2,
            self::Forward => 3,
        };
    }

    /** How likely a player in this position is to score (used by the simulator). */
    public function scoringWeight(): int
    {
        return match ($this) {
            self::Goalkeeper => 0,
            self::Defender => 1,
            self::Midfielder => 3,
            self::Forward => 5,
        };
    }
}
