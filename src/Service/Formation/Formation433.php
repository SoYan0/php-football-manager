<?php

declare(strict_types=1);

namespace App\Service\Formation;

use App\Model\TeamStrength;

final class Formation433 implements FormationStrategyInterface
{
    public function key(): string
    {
        return '4-3-3';
    }

    public function description(): string
    {
        return 'Hücum: hücum +%10, orta saha -%3, defans -%8.';
    }

    public function slots(): array
    {
        return ['DEF' => 4, 'MID' => 3, 'FWD' => 3];
    }

    public function adjust(TeamStrength $strength): TeamStrength
    {
        return $strength->multiply(1.0, 0.92, 0.97, 1.10);
    }
}
