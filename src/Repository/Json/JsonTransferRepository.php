<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\Transfer;
use App\Repository\TransferRepositoryInterface;

final class JsonTransferRepository implements TransferRepositoryInterface
{
    private const COLLECTION = 'transfers';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function all(): array
    {
        $transfers = array_map(Transfer::fromArray(...), $this->store->read(self::COLLECTION));
        usort($transfers, static fn (Transfer $a, Transfer $b): int => $b->id <=> $a->id);

        return $transfers;
    }

    public function findByPlayer(int $playerId): array
    {
        return array_values(array_filter($this->all(), static fn (Transfer $t): bool => $t->playerId === $playerId));
    }

    public function add(Transfer $transfer): Transfer
    {
        return $this->store->transactional(function () use ($transfer): Transfer {
            $rows = $this->store->read(self::COLLECTION);
            $saved = new Transfer(
                IdGenerator::next($rows),
                $transfer->playerId,
                $transfer->playerName,
                $transfer->fromTeamId,
                $transfer->toTeamId,
                $transfer->fee,
                $transfer->type,
                $transfer->createdAt,
            );
            $rows[] = $saved->toArray();
            $this->store->write(self::COLLECTION, $rows);

            return $saved;
        });
    }
}
