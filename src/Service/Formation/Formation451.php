<?php

declare(strict_types=1);

namespace App\Service\Formation;

use App\Model\TeamStrength;

final class Formation451 implements FormationStrategyInterface
{
    public function key(): string
    {
        return '4-5-1';
    }

    public function description(): string
    {
        return 'Orta saha hâkimiyeti: orta saha +%8, defans +%2, hücum -%8.';
    }

    public function slots(): array
    {
        return ['DEF' => 4, 'MID' => 5, 'FWD' => 1];
    }

    public function adjust(TeamStrength $strength): TeamStrength
    {
        return $strength->multiply(1.0, 1.02, 1.08, 0.92);
    }
}
