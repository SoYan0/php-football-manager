<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\FixtureRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Repository\TeamRepositoryInterface;

/**
 * Season statistics of one club (FR-28) and of one player (FR-29),
 * calculated from the played fixtures and their results.
 */
final class ClubStatsService
{
    public function __construct(
        private readonly TeamRepositoryInterface $teams,
        private readonly FixtureRepositoryInterface $fixtures,
        private readonly ResultRepositoryInterface $results,
    ) {
    }

    /**
     * @return array{
     *     played: int,
     *     home: array{won: int, drawn: int, lost: int, for: int, against: int},
     *     away: array{won: int, drawn: int, lost: int, for: int, against: int},
     *     goals_per_match: float,
     *     clean_sheets: int,
     *     biggest_win: array{fixture_id: int, opponent: string, scored: int, conceded: int, home: bool}|null,
     *     top_scorer: array{player_id: int, name: string, goals: int}|null
     * }
     */
    public function clubStats(int $teamId): array
    {
        $empty = ['won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0];
        $stats = ['home' => $empty, 'away' => $empty];
        $cleanSheets = 0;
        $best = null;
        $bestKey = null;
        $scorers = [];
        $names = [];
        foreach ($this->teams->all() as $team) {
            $names[$team->id] = $team->name;
        }

        foreach ($this->playedMatches() as [$fixture, $result]) {
            if (!$fixture->involves($teamId)) {
                continue;
            }
            $isHome = $fixture->homeTeamId === $teamId;
            $side = $isHome ? 'home' : 'away';
            $scored = $isHome ? $result->homeGoals : $result->awayGoals;
            $conceded = $isHome ? $result->awayGoals : $result->homeGoals;

            $stats[$side]['for'] += $scored;
            $stats[$side]['against'] += $conceded;
            $stats[$side][match ($scored <=> $conceded) { 1 => 'won', 0 => 'drawn', default => 'lost' }]++;
            if ($conceded === 0) {
                $cleanSheets++;
            }
            $key = [$scored - $conceded, $scored, -$fixture->id];
            if ($scored > $conceded && ($bestKey === null || $key > $bestKey)) {
                $bestKey = $key;
                $opponent = $isHome ? $fixture->awayTeamId : $fixture->homeTeamId;
                $best = [
                    'fixture_id' => $fixture->id,
                    'opponent' => $names[$opponent] ?? '?',
                    'scored' => $scored,
                    'conceded' => $conceded,
                    'home' => $isHome,
                ];
            }
            foreach ($result->events as $event) {
                if ($event->teamId === $teamId) {
                    $scorers[$event->playerId] ??= ['player_id' => $event->playerId, 'name' => $event->playerName, 'goals' => 0];
                    $scorers[$event->playerId]['goals']++;
                }
            }
        }

        $played = array_sum(array_map(static fn (array $s): int => $s['won'] + $s['drawn'] + $s['lost'], $stats));
        $goals = $stats['home']['for'] + $stats['away']['for'];
        $scorers = array_values($scorers);
        usort($scorers, static fn (array $a, array $b): int => [$b['goals'], $a['name']] <=> [$a['goals'], $b['name']]);

        return [
            'played' => $played,
            'home' => $stats['home'],
            'away' => $stats['away'],
            'goals_per_match' => $played === 0 ? 0.0 : round($goals / $played, 2),
            'clean_sheets' => $cleanSheets,
            'biggest_win' => $best,
            'top_scorer' => $scorers[0] ?? null,
        ];
    }

    /** Goals scored by one player in the current season. */
    public function playerGoals(int $playerId): int
    {
        $goals = 0;
        foreach ($this->results->all() as $result) {
            foreach ($result->events as $event) {
                if ($event->playerId === $playerId) {
                    $goals++;
                }
            }
        }

        return $goals;
    }

    /**
     * @return list<array{0: \App\Model\Fixture, 1: \App\Model\MatchResult}>
     */
    private function playedMatches(): array
    {
        $results = [];
        foreach ($this->results->all() as $result) {
            $results[$result->fixtureId] = $result;
        }
        $matches = [];
        foreach ($this->fixtures->all() as $fixture) {
            if ($fixture->played && isset($results[$fixture->id])) {
                $matches[] = [$fixture, $results[$fixture->id]];
            }
        }

        return $matches;
    }
}
