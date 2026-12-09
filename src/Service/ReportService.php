<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Team;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\TeamRepositoryInterface;

/**
 * Statistics page (FR-22). In Stage 3 these become JOIN / GROUP BY queries.
 */
final class ReportService
{
    public function __construct(
        private readonly TeamRepositoryInterface $teams,
        private readonly FixtureRepositoryInterface $fixtures,
        private readonly ResultRepositoryInterface $results,
    ) {
    }

    /**
     * @return list<array{player_id: int, name: string, team: string, goals: int}>
     */
    public function topScorers(int $limit = 10): array
    {
        $names = $this->teamNames();
        $scorers = [];
        foreach ($this->results->all() as $result) {
            foreach ($result->events as $event) {
                $id = $event->playerId;
                $scorers[$id] ??= [
                    'player_id' => $id,
                    'name' => $event->playerName,
                    'team' => $names[$event->teamId] ?? '?',
                    'goals' => 0,
                ];
                $scorers[$id]['goals']++;
                $scorers[$id]['team'] = $names[$event->teamId] ?? '?'; // latest club
            }
        }
        $scorers = array_values($scorers);
        usort($scorers, static fn (array $a, array $b): int => [$b['goals'], $a['name']] <=> [$a['goals'], $b['name']]);

        return array_slice($scorers, 0, $limit);
    }

    /**
     * @return array{matches: int, goals: int, average: float, home_wins: int, draws: int, away_wins: int,
     *               home_pct: float, draw_pct: float, away_pct: float}
     */
    public function summary(): array
    {
        $matches = $goals = $home = $draws = $away = 0;
        foreach ($this->results->all() as $r) {
            $matches++;
            $goals += $r->homeGoals + $r->awayGoals;
            if ($r->homeGoals > $r->awayGoals) {
                $home++;
            } elseif ($r->homeGoals === $r->awayGoals) {
                $draws++;
            } else {
                $away++;
            }
        }
        $pct = static fn (int $n): float => $matches === 0 ? 0.0 : round($n * 100 / $matches, 1);

        return [
            'matches' => $matches,
            'goals' => $goals,
            'average' => $matches === 0 ? 0.0 : round($goals / $matches, 2),
            'home_wins' => $home,
            'draws' => $draws,
            'away_wins' => $away,
            'home_pct' => $pct($home),
            'draw_pct' => $pct($draws),
            'away_pct' => $pct($away),
        ];
    }

    /**
     * Match with the largest goal margin (ties: more goals, then earlier fixture).
     *
     * @return array{fixture_id: int, week: int, home: string, away: string, home_goals: int, away_goals: int}|null
     */
    public function biggestWin(): ?array
    {
        $names = $this->teamNames();
        $fixtures = [];
        foreach ($this->fixtures->all() as $fixture) {
            $fixtures[$fixture->id] = $fixture;
        }
        $best = null;
        $bestKey = null;
        foreach ($this->results->all() as $r) {
            $fixture = $fixtures[$r->fixtureId] ?? null;
            if ($fixture === null) {
                continue;
            }
            $key = [abs($r->homeGoals - $r->awayGoals), $r->homeGoals + $r->awayGoals, -$r->fixtureId];
            if ($bestKey === null || $key > $bestKey) {
                $bestKey = $key;
                $best = [
                    'fixture_id' => $r->fixtureId,
                    'week' => $fixture->week,
                    'home' => $names[$fixture->homeTeamId] ?? '?',
                    'away' => $names[$fixture->awayTeamId] ?? '?',
                    'home_goals' => $r->homeGoals,
                    'away_goals' => $r->awayGoals,
                ];
            }
        }

        return $best;
    }

    /**
     * @return array<int, string>
     */
    private function teamNames(): array
    {
        $names = [];
        foreach ($this->teams->all() as $team) {
            /** @var Team $team */
            $names[$team->id] = $team->name;
        }

        return $names;
    }
}
