<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\GoalEvent;
use App\Model\MatchResult;
use App\Model\TeamStrength;
use App\Repository\ResultRepositoryInterface;

final class PdoResultRepository implements ResultRepositoryInterface
{
    private const COLUMNS = 'fixture_id, home_goals, away_goals, seed, home_formation, away_formation,
        home_gk, home_def, home_mid, home_att, away_gk, away_def, away_mid, away_att, played_at';

    /** Goals with the scorer's name (JOIN players). */
    private const EVENTS = 'SELECT g.fixture_id, g.minute, g.team_id, g.player_id, p.name AS player_name
        FROM goal_events g JOIN players p ON p.id = g.player_id';

    public function __construct(private readonly Database $db)
    {
    }

    public function findByFixture(int $fixtureId): ?MatchResult
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM results WHERE fixture_id = ?', [$fixtureId]);
        if ($row === null) {
            return null;
        }
        $events = $this->db->all(self::EVENTS . ' WHERE g.fixture_id = ? ORDER BY g.minute, g.id', [$fixtureId]);

        return $this->map($row, $events);
    }

    public function all(): array
    {
        $eventsByFixture = [];
        foreach ($this->db->all(self::EVENTS . ' ORDER BY g.fixture_id, g.minute, g.id') as $event) {
            $eventsByFixture[(int) $event['fixture_id']][] = $event;
        }
        $results = [];
        foreach ($this->db->all('SELECT ' . self::COLUMNS . ' FROM results ORDER BY fixture_id') as $row) {
            $results[] = $this->map($row, $eventsByFixture[(int) $row['fixture_id']] ?? []);
        }

        return $results;
    }

    /**
     * Plain INSERT on purpose: fixture_id is the primary key, so a fixture that is
     * already played cannot get a second result, even from a concurrent request (FR-10).
     */
    public function save(MatchResult $result): void
    {
        $this->db->transactional(function () use ($result): void {
            $home = $result->homeStrength->toArray();
            $away = $result->awayStrength->toArray();
            $this->db->run(
                'INSERT INTO results (fixture_id, home_goals, away_goals, seed, home_formation, away_formation,
                     home_gk, home_def, home_mid, home_att, away_gk, away_def, away_mid, away_att, played_at)
                 VALUES (:fixture, :hg, :ag, :seed, :hf, :af, :hgk, :hdef, :hmid, :hatt, :agk, :adef, :amid, :aatt, :played)',
                [
                    'fixture' => $result->fixtureId,
                    'hg' => $result->homeGoals,
                    'ag' => $result->awayGoals,
                    'seed' => $result->seed,
                    'hf' => $result->homeFormation,
                    'af' => $result->awayFormation,
                    'hgk' => (string) $home['goalkeeping'],
                    'hdef' => (string) $home['defence'],
                    'hmid' => (string) $home['midfield'],
                    'hatt' => (string) $home['attack'],
                    'agk' => (string) $away['goalkeeping'],
                    'adef' => (string) $away['defence'],
                    'amid' => (string) $away['midfield'],
                    'aatt' => (string) $away['attack'],
                    'played' => $this->db->toDateTime($result->playedAt),
                ],
            );
            foreach ($result->events as $event) {
                $this->db->run(
                    'INSERT INTO goal_events (fixture_id, minute, team_id, player_id) VALUES (?, ?, ?, ?)',
                    [$result->fixtureId, $event->minute, $event->teamId, $event->playerId],
                );
            }
        });
    }

    public function deleteAll(): void
    {
        $this->db->run('DELETE FROM results');     // goal_events go too (ON DELETE CASCADE)
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $events
     */
    private function map(array $row, array $events): MatchResult
    {
        $r = static fn (string $key): float => (float) (is_numeric($row[$key]) ? $row[$key] : 0);

        return new MatchResult(
            (int) $row['fixture_id'],
            (int) $row['home_goals'],
            (int) $row['away_goals'],
            (int) $row['seed'],
            (string) $row['home_formation'],
            (string) $row['away_formation'],
            new TeamStrength($r('home_gk'), $r('home_def'), $r('home_mid'), $r('home_att')),
            new TeamStrength($r('away_gk'), $r('away_def'), $r('away_mid'), $r('away_att')),
            array_map(GoalEvent::fromArray(...), $events),
            $this->db->fromDateTime($row['played_at']),
        );
    }
}
