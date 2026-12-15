<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\FixtureRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\TeamRepositoryInterface;

/**
 * Stage 2 reports: the "JOIN" and "GROUP BY" are done with PHP arrays.
 */
final class JsonReportRepository implements ReportRepositoryInterface
{
    public function __construct(
        private readonly TeamRepositoryInterface $teams,
        private readonly FixtureRepositoryInterface $fixtures,
        private readonly ResultRepositoryInterface $results,
    ) {
    }

    public function topScorers(int $limit): array
    {
        $names = $this->teamNames();
        $scorers = [];
        foreach ($this->results->all() as $result) {
            foreach ($result->events as $event) {
                $id = $event->playerId;
                $scorers[$id] ??= ['player_id' => $id, 'name' => $event->playerName, 'team' => '?', 'goals' => 0, 'last' => 0];
                $scorers[$id]['goals']++;
                if ($result->fixtureId >= $scorers[$id]['last']) {   // club of the latest goal
                    $scorers[$id]['last'] = $result->fixtureId;
                    $scorers[$id]['team'] = $names[$event->teamId] ?? '?';
                }
            }
        }
        $rows = array_map(
            static fn (array $s): array => ['player_id' => $s['player_id'], 'name' => $s['name'], 'team' => $s['team'], 'goals' => $s['goals']],
            array_values($scorers),
        );
        usort($rows, static fn (array $a, array $b): int => [$b['goals'], $a['name'], $a['player_id']] <=> [$a['goals'], $b['name'], $b['player_id']]);

        return array_slice($rows, 0, $limit);
    }

    public function totals(): array
    {
        $totals = ['matches' => 0, 'goals' => 0, 'home_wins' => 0, 'draws' => 0, 'away_wins' => 0];
        foreach ($this->results->all() as $r) {
            $totals['matches']++;
            $totals['goals'] += $r->homeGoals + $r->awayGoals;
            $key = $r->homeGoals <=> $r->awayGoals;
            $totals[match ($key) { 1 => 'home_wins', 0 => 'draws', default => 'away_wins' }]++;
        }

        return $totals;
    }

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
            $names[$team->id] = $team->name;
        }

        return $names;
    }
}
