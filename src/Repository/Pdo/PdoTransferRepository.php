<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Model\Transfer;
use App\Repository\TransferRepositoryInterface;

final class PdoTransferRepository implements TransferRepositoryInterface
{
    public function __construct(private readonly Database $db)
    {
    }

    public function all(): array
    {
        return array_map($this->map(...), $this->db->all(
            'SELECT t.id, t.player_id, p.name AS player_name, t.from_team_id, t.to_team_id, t.fee, t.type, t.created_at
             FROM transfers t JOIN players p ON p.id = t.player_id
             ORDER BY t.id DESC',
        ));
    }

    public function findByPlayer(int $playerId): array
    {
        return array_map($this->map(...), $this->db->all(
            'SELECT t.id, t.player_id, p.name AS player_name, t.from_team_id, t.to_team_id, t.fee, t.type, t.created_at
             FROM transfers t JOIN players p ON p.id = t.player_id
             WHERE t.player_id = ?
             ORDER BY t.id DESC',
            [$playerId],
        ));
    }

    public function add(Transfer $transfer): Transfer
    {
        $this->db->run(
            'INSERT INTO transfers (player_id, from_team_id, to_team_id, fee, type, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $transfer->playerId,
                $transfer->fromTeamId,
                $transfer->toTeamId,
                $transfer->fee,
                $transfer->type->value,
                $this->db->toDateTime($transfer->createdAt),
            ],
        );

        return new Transfer(
            $this->db->lastId(),
            $transfer->playerId,
            $transfer->playerName,
            $transfer->fromTeamId,
            $transfer->toTeamId,
            $transfer->fee,
            $transfer->type,
            $transfer->createdAt,
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function map(array $row): Transfer
    {
        $row['created_at'] = $this->db->fromDateTime($row['created_at']);

        return Transfer::fromArray($row);
    }
}
