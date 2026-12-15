<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\Fixture;
use App\Repository\FixtureRepositoryInterface;

final class PdoFixtureRepository implements FixtureRepositoryInterface
{
    private const COLUMNS = 'id, week, home_team_id, away_team_id, played';

    public function __construct(private readonly Database $db)
    {
    }

    public function findById(int $id): ?Fixture
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM fixtures WHERE id = ?' . $this->db->lock(), [$id]);

        return $row === null ? null : Fixture::fromArray($row);
    }

    public function all(): array
    {
        return array_map(Fixture::fromArray(...), $this->db->all('SELECT ' . self::COLUMNS . ' FROM fixtures ORDER BY week, id'));
    }

    public function findByWeek(int $week): array
    {
        return array_map(
            Fixture::fromArray(...),
            $this->db->all('SELECT ' . self::COLUMNS . ' FROM fixtures WHERE week = ? ORDER BY id' . $this->db->lock(), [$week]),
        );
    }

    public function replaceAll(array $fixtures): void
    {
        $this->db->transactional(function () use ($fixtures): void {
            $this->deleteAll();
            foreach ($fixtures as $fixture) {
                $this->insert($fixture);
            }
        });
    }

    public function save(Fixture $fixture): void
    {
        $this->db->run(
            'INSERT INTO fixtures (id, week, home_team_id, away_team_id, played) VALUES (:id, :week, :home, :away, :played)
             ON DUPLICATE KEY UPDATE week = VALUES(week), home_team_id = VALUES(home_team_id),
                 away_team_id = VALUES(away_team_id), played = VALUES(played)',
            $this->params($fixture),
        );
    }

    public function deleteAll(): void
    {
        $this->db->run('DELETE FROM fixtures');   // results and goal_events go too (ON DELETE CASCADE)
    }

    private function insert(Fixture $fixture): void
    {
        $this->db->run(
            'INSERT INTO fixtures (id, week, home_team_id, away_team_id, played) VALUES (:id, :week, :home, :away, :played)',
            $this->params($fixture),
        );
    }

    /**
     * @return array<string, int>
     */
    private function params(Fixture $fixture): array
    {
        return [
            'id' => $fixture->id,
            'week' => $fixture->week,
            'home' => $fixture->homeTeamId,
            'away' => $fixture->awayTeamId,
            'played' => $fixture->played ? 1 : 0,
        ];
    }
}
