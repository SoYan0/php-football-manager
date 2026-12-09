<?php

declare(strict_types=1);

namespace App\Service\Formation;

use App\Model\TeamStrength;

final class Formation532 implements FormationStrategyInterface
{
    public function key(): string
    {
        return '5-3-2';
    }

    public function description(): string
    {
        return 'Defensive: defence +12%, midfield -3%, attack -12%.';
    }

    public function slots(): array
    {
        return ['DEF' => 5, 'MID' => 3, 'FWD' => 2];
    }

    public function adjust(TeamStrength $strength): TeamStrength
    {
        return $strength->multiply(1.0, 1.12, 0.97, 0.88);
    }
}
