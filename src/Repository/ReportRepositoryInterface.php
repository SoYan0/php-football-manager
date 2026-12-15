<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Read-only statistics (FR-22). Stage 2 computes them in PHP from the JSON data;
 * Stage 3 computes them in MySQL with JOIN + GROUP BY.
 */
interface ReportRepositoryInterface
{
    /**
     * Players with the most goals; ties by name.
     *
     * @return list<array{player_id: int, name: string, team: string, goals: int}>
     */
    public function topScorers(int $limit): array;

    /**
     * @return array{matches: int, goals: int, home_wins: int, draws: int, away_wins: int}
     */
    public function totals(): array;

    /**
     * Played match with the largest goal margin (ties: more goals, then earlier fixture).
     *
     * @return array{fixture_id: int, week: int, home: string, away: string, home_goals: int, away_goals: int}|null
     */
    public function biggestWin(): ?array;
}
