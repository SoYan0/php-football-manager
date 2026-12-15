<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Player;
use App\Model\Team;
use App\Model\Transfer;
use App\Model\TransferType;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\Clock\ClockInterface;

/**
 * Transfer market rules (FR-18 … FR-21).
 *
 * Every operation re-reads the team and player inside a transaction, checks the
 * rules and only then changes data. If any rule fails nothing is saved. Because
 * the transaction holds an exclusive lock, two managers cannot buy the same
 * player at the same moment (Stage 3: SELECT ... FOR UPDATE).
 */
final class TransferService
{
    public const MIN_SQUAD = 14;
    public const MAX_SQUAD = 25;
    public const QUICK_SALE_PERCENT = 75;
    public const MAX_ASKING_PRICE = 500_000_000;

    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
        private readonly TransferRepositoryInterface $transfers,
        private readonly ClockInterface $clock,
    ) {
    }

    public function buy(int $buyerTeamId, int $playerId): Transfer
    {
        return $this->tx->transactional(function () use ($buyerTeamId, $playerId): Transfer {
            $buyer = $this->team($buyerTeamId);
            $player = $this->players->findById($playerId)
                ?? throw new TransferException('Oyuncu bulunamadı.');

            if ($player->teamId === $buyer->id) {
                throw new TransferException($player->name . ' zaten kadronuzda.');
            }
            if (!$player->isAvailable()) {
                throw new TransferException($player->name . ' satılık değil.');
            }
            if ($this->players->countByTeam($buyer->id) >= self::MAX_SQUAD) {
                throw new TransferException(sprintf('Kadronuzda zaten %d oyuncu var (en fazla bu kadar olabilir).', self::MAX_SQUAD));
            }

            $seller = $player->teamId === null ? null : $this->team($player->teamId);
            if ($seller !== null && $this->players->countByTeam($seller->id) <= self::MIN_SQUAD) {
                throw new TransferException(sprintf(
                    '%s satış yapamaz: bir kulüpte en az %d oyuncu kalmalıdır.',
                    $seller->name,
                    self::MIN_SQUAD,
                ));
            }

            $price = $player->price();
            if ($buyer->budget < $price) {
                throw new TransferException(sprintf(
                    'Bütçe yetersiz: %s %s tutuyor, sizin bütçeniz %s.',
                    $player->name,
                    money($price),
                    money($buyer->budget),
                ));
            }

            $buyer->budget -= $price;
            $this->teams->save($buyer);
            if ($seller !== null) {
                $seller->budget += $price;
                $this->teams->save($seller);
            }

            $fromTeamId = $player->teamId;
            $player->teamId = $buyer->id;
            $player->isListed = false;
            $player->askingPrice = null;
            $this->players->save($player);

            return $this->record($player, $fromTeamId, $buyer->id, $price, TransferType::Purchase);
        });
    }

    public function listPlayer(int $teamId, int $playerId, int $askingPrice): Player
    {
        if ($askingPrice <= 0 || $askingPrice > self::MAX_ASKING_PRICE) {
            throw new TransferException(sprintf('İstenen fiyat 1 € ile %s arasında olmalıdır.', money(self::MAX_ASKING_PRICE)));
        }

        return $this->tx->transactional(function () use ($teamId, $playerId, $askingPrice): Player {
            $player = $this->ownedPlayer($teamId, $playerId);
            $player->isListed = true;
            $player->askingPrice = $askingPrice;

            return $this->players->save($player);
        });
    }

    public function delist(int $teamId, int $playerId): Player
    {
        return $this->tx->transactional(function () use ($teamId, $playerId): Player {
            $player = $this->ownedPlayer($teamId, $playerId);
            $player->isListed = false;
            $player->askingPrice = null;

            return $this->players->save($player);
        });
    }

    /** Sells the player to the free-agent pool for 75% of market value. */
    public function quickSell(int $teamId, int $playerId): Transfer
    {
        return $this->tx->transactional(function () use ($teamId, $playerId): Transfer {
            $team = $this->team($teamId);
            $player = $this->ownedPlayer($teamId, $playerId);
            if ($this->players->countByTeam($teamId) <= self::MIN_SQUAD) {
                throw new TransferException(sprintf('Kadronuzda en az %d oyuncu kalmalıdır.', self::MIN_SQUAD));
            }

            $fee = self::quickSalePrice($player);
            $team->budget += $fee;
            $this->teams->save($team);

            $player->teamId = null;
            $player->isListed = false;
            $player->askingPrice = null;
            $this->players->save($player);

            return $this->record($player, $teamId, null, $fee, TransferType::QuickSale);
        });
    }

    public static function quickSalePrice(Player $player): int
    {
        return intdiv($player->value * self::QUICK_SALE_PERCENT, 100);
    }

    private function team(int $teamId): Team
    {
        return $this->teams->findById($teamId) ?? throw new TransferException('Kulüp bulunamadı.');
    }

    private function ownedPlayer(int $teamId, int $playerId): Player
    {
        $player = $this->players->findById($playerId);
        if ($player === null || $player->teamId !== $teamId) {
            throw new TransferException('Bu işlemi yalnızca kendi kadronuzdaki oyuncularla yapabilirsiniz.');
        }

        return $player;
    }

    private function record(Player $player, ?int $from, ?int $to, int $fee, TransferType $type): Transfer
    {
        return $this->transfers->add(new Transfer(
            0,
            $player->id,
            $player->name,
            $from,
            $to,
            $fee,
            $type,
            $this->clock->now()->format(DATE_ATOM),
        ));
    }
}
