<?php

declare(strict_types=1);

namespace App\Service\Formation;

use App\Model\TeamStrength;

final class Formation442 implements FormationStrategyInterface
{
    public function key(): string
    {
        return '4-4-2';
    }

    public function description(): string
    {
        return 'Balanced: no bonus, no penalty.';
    }

    public function slots(): array
    {
        return ['DEF' => 4, 'MID' => 4, 'FWD' => 2];
    }

    public function adjust(TeamStrength $strength): TeamStrength
    {
        return $strength;
    }
}
