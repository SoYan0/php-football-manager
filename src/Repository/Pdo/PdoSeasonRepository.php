<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\Season;
use App\Repository\SeasonRepositoryInterface;

final class PdoSeasonRepository implements SeasonRepositoryInterface
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Inside a transaction the single season row is locked (FOR UPDATE). Playing a week
     * reads it first, so two "play next week" requests run one after the other.
     */
    public function get(): ?Season
    {
        $row = $this->db->one('SELECT seed, total_weeks, generated_at FROM seasons WHERE id = 1' . $this->db->lock());
        if ($row === null) {
            return null;
        }
        $row['generated_at'] = $this->db->fromDateTime($row['generated_at']);

        return Season::fromArray($row);
    }

    public function save(Season $season): void
    {
        $this->db->run(
            'INSERT INTO seasons (id, seed, total_weeks, generated_at) VALUES (1, :seed, :weeks, :at)
             ON DUPLICATE KEY UPDATE seed = VALUES(seed), total_weeks = VALUES(total_weeks), generated_at = VALUES(generated_at)',
            ['seed' => $season->seed, 'weeks' => $season->totalWeeks, 'at' => $this->db->toDateTime($season->generatedAt)],
        );
    }

    public function clear(): void
    {
        $this->db->run('DELETE FROM seasons');
    }
}
