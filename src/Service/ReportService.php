<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\ReportRepositoryInterface;

/**
 * Statistics page (FR-22). The numbers come from ReportRepositoryInterface:
 * PHP arrays in Stage 2, JOIN + GROUP BY queries in Stage 3.
 */
final class ReportService
{
    public function __construct(private readonly ReportRepositoryInterface $reports)
    {
    }

    /**
     * @return list<array{player_id: int, name: string, team: string, goals: int}>
     */
    public function topScorers(int $limit = 10): array
    {
        return $this->reports->topScorers($limit);
    }

    /**
     * @return array{matches: int, goals: int, average: float, home_wins: int, draws: int, away_wins: int,
     *               home_pct: float, draw_pct: float, away_pct: float}
     */
    public function summary(): array
    {
        $t = $this->reports->totals();
        $matches = $t['matches'];
        $pct = static fn (int $n): float => $matches === 0 ? 0.0 : round($n * 100 / $matches, 1);

        return [
            'matches' => $matches,
            'goals' => $t['goals'],
            'average' => $matches === 0 ? 0.0 : round($t['goals'] / $matches, 2),
            'home_wins' => $t['home_wins'],
            'draws' => $t['draws'],
            'away_wins' => $t['away_wins'],
            'home_pct' => $pct($t['home_wins']),
            'draw_pct' => $pct($t['draws']),
            'away_pct' => $pct($t['away_wins']),
        ];
    }

    /**
     * @return array{fixture_id: int, week: int, home: string, away: string, home_goals: int, away_goals: int}|null
     */
    public function biggestWin(): ?array
    {
        return $this->reports->biggestWin();
    }
}
