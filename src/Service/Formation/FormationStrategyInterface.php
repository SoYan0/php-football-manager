<?php

declare(strict_types=1);

namespace App\Service\Formation;

use App\Model\TeamStrength;

/**
 * Strategy pattern: each formation decides
 *  1) how many defenders, midfielders and forwards start (slots), and
 *  2) how it changes the team's strength (adjust).
 * MatchSimulator only knows this interface, so a new formation is a new class.
 */
interface FormationStrategyInterface
{
    /** Identifier stored with the team, e.g. "4-4-2". */
    public function key(): string;

    public function description(): string;

    /**
     * Outfield slots; together they must add up to 10 (plus 1 goalkeeper).
     *
     * @return array{DEF: int, MID: int, FWD: int}
     */
    public function slots(): array;

    public function adjust(TeamStrength $strength): TeamStrength;
}
