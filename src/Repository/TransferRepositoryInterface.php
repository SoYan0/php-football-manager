<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Transfer;

interface TransferRepositoryInterface
{
    /** @return list<Transfer> newest first */
    public function all(): array;

    /** @return list<Transfer> transfers of one player, newest first (FR-29) */
    public function findByPlayer(int $playerId): array;

    /** Stores a new transfer and returns it with its assigned id. */
    public function add(Transfer $transfer): Transfer;
}
