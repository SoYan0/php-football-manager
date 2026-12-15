<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\ReportRepositoryInterface;

/**
 * Stage 3 reports: computed by MySQL with JOIN + GROUP BY (FR-22).
 */
final class PdoReportRepository implements ReportRepositoryInterface
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Gol krallığı: goller oyuncuya göre gruplanır; takım, oyuncunun son golünü attığı kulüptür.
     */
    public function topScorers(int $limit): array
    {
        $rows = $this->db->all(
            'SELECT p.id AS player_id, p.name, t.name AS team, s.goals
             FROM (
                 SELECT g.player_id, COUNT(*) AS goals, MAX(g.fixture_id) AS last_fixture
                 FROM goal_events g
                 GROUP BY g.player_id
             ) s
             JOIN players p ON p.id = s.player_id
             JOIN goal_events lg ON lg.player_id = s.player_id AND lg.fixture_id = s.last_fixture
             JOIN teams t ON t.id = lg.team_id
             GROUP BY p.id, p.name, t.name, s.goals
             ORDER BY s.goals DESC, p.name COLLATE utf8mb4_bin, p.id
             LIMIT :limit',
            ['limit' => $limit],
        );

        return array_map(static fn (array $r): array => [
            'player_id' => (int) $r['player_id'],
            'name' => (string) $r['name'],
            'team' => (string) $r['team'],
            'goals' => (int) $r['goals'],
        ], $rows);
    }

    public function totals(): array
    {
        $row = $this->db->one(
            'SELECT COUNT(*) AS matches,
                    COALESCE(SUM(home_goals + away_goals), 0) AS goals,
                    COALESCE(SUM(home_goals > away_goals), 0) AS home_wins,
                    COALESCE(SUM(home_goals = away_goals), 0) AS draws,
                    COALESCE(SUM(home_goals < away_goals), 0) AS away_wins
             FROM results',
        ) ?? [];

        return [
            'matches' => (int) ($row['matches'] ?? 0),
            'goals' => (int) ($row['goals'] ?? 0),
            'home_wins' => (int) ($row['home_wins'] ?? 0),
            'draws' => (int) ($row['draws'] ?? 0),
            'away_wins' => (int) ($row['away_wins'] ?? 0),
        ];
    }

    public function biggestWin(): ?array
    {
        $row = $this->db->one(
            'SELECT r.fixture_id, f.week, h.name AS home, a.name AS away, r.home_goals, r.away_goals
             FROM results r
             JOIN fixtures f ON f.id = r.fixture_id
             JOIN teams h ON h.id = f.home_team_id
             JOIN teams a ON a.id = f.away_team_id
             ORDER BY ABS(CAST(r.home_goals AS SIGNED) - CAST(r.away_goals AS SIGNED)) DESC,
                      (r.home_goals + r.away_goals) DESC, r.fixture_id ASC
             LIMIT 1',
        );
        if ($row === null) {
            return null;
        }

        return [
            'fixture_id' => (int) $row['fixture_id'],
            'week' => (int) $row['week'],
            'home' => (string) $row['home'],
            'away' => (string) $row['away'],
            'home_goals' => (int) $row['home_goals'],
            'away_goals' => (int) $row['away_goals'],
        ];
    }
}
