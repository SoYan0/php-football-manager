<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\Player;
use App\Model\Position;
use App\Model\TransferType;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\TransferException;
use App\Service\TransferService;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;
use Tests\Support\UsesTempDataDir;

/** FR-18 … FR-21: transfer market rules. */
final class TransferServiceTest extends TestCase
{
    use UsesTempDataDir;

    private TransferService $service;
    private PlayerRepositoryInterface $players;
    private TeamRepositoryInterface $teams;

    private function given(int $buyerBudget = 1_000_000, int $buyerSquad = 16, int $sellerSquad = 16): void
    {
        $this->service = $this->container->get(TransferService::class);
        $this->players = $this->container->get(PlayerRepositoryInterface::class);
        $this->teams = $this->container->get(TeamRepositoryInterface::class);

        $this->teams->save(Factory::team(0, 'Buyer FC', '4-4-2', $buyerBudget));
        $this->teams->save(Factory::team(0, 'Seller FC', '4-4-2', 500_000));
        foreach (array_slice(Factory::squad(1, 70, 0), 0, $buyerSquad) as $p) {
            $p->id = 0;
            $this->players->save($p);
        }
        foreach (array_slice(Factory::squad(2, 70, 0), 0, $sellerSquad) as $p) {
            $p->id = 0;
            $this->players->save($p);
        }
    }

    private function listedSellerPlayer(int $askingPrice): Player
    {
        $player = $this->players->findByTeam(2)[5];
        $player->isListed = true;
        $player->askingPrice = $askingPrice;

        return $this->players->save($player);
    }

    public function testBuyingMovesPlayerAndMoneyAndRecordsTheTransfer(): void
    {
        $this->given(1_000_000);
        $player = $this->listedSellerPlayer(600_000);

        $transfer = $this->service->buy(1, $player->id);

        $moved = $this->players->findById($player->id);
        self::assertNotNull($moved);
        self::assertSame(1, $moved->teamId);
        self::assertFalse($moved->isListed);
        self::assertSame(400_000, $this->teams->findById(1)?->budget);
        self::assertSame(1_100_000, $this->teams->findById(2)?->budget);
        self::assertSame(600_000, $transfer->fee);
        self::assertSame(TransferType::Purchase, $transfer->type);
        self::assertCount(1, $this->container->get(TransferRepositoryInterface::class)->all());
    }

    public function testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges(): void
    {
        $this->given(100_000);
        $player = $this->listedSellerPlayer(600_000);

        try {
            $this->service->buy(1, $player->id);
            self::fail('Expected a TransferException.');
        } catch (TransferException $e) {
            self::assertStringContainsString('Not enough budget', $e->getMessage());
        }
        self::assertSame(2, $this->players->findById($player->id)?->teamId);
        self::assertSame(100_000, $this->teams->findById(1)?->budget);
        self::assertSame([], $this->container->get(TransferRepositoryInterface::class)->all());
    }

    public function testCannotBuyAnUnlistedPlayer(): void
    {
        $this->given();
        $player = $this->players->findByTeam(2)[5];

        $this->expectException(TransferException::class);
        $this->expectExceptionMessage('not for sale');
        $this->service->buy(1, $player->id);
    }

    public function testCannotBuyOwnPlayer(): void
    {
        $this->given();
        $own = $this->players->findByTeam(1)[0];

        $this->expectException(TransferException::class);
        $this->service->buy(1, $own->id);
    }

    public function testSquadCannotGrowAboveTheMaximum(): void
    {
        $this->given(10_000_000);
        for ($i = 0; $i < TransferService::MAX_SQUAD - 16; $i++) {
            $this->players->save(Factory::player(0, 1, Position::Midfielder));
        }
        $player = $this->listedSellerPlayer(1000);

        $this->expectException(TransferException::class);
        $this->expectExceptionMessage('maximum');
        $this->service->buy(1, $player->id);
    }

    public function testSellerMustKeepTheMinimumSquad(): void
    {
        $this->given(1_000_000, 16, TransferService::MIN_SQUAD);
        $player = $this->listedSellerPlayer(1000);

        $this->expectException(TransferException::class);
        $this->expectExceptionMessage('at least 14');
        $this->service->buy(1, $player->id);
    }

    public function testFreeAgentsCostTheirMarketValueAndNobodyIsPaid(): void
    {
        $this->given(1_000_000);
        $free = $this->players->save(Factory::player(0, null, Position::Forward, 75, 'Free Agent', 300_000));

        $transfer = $this->service->buy(1, $free->id);

        self::assertNull($transfer->fromTeamId);
        self::assertSame(700_000, $this->teams->findById(1)?->budget);
        self::assertSame(500_000, $this->teams->findById(2)?->budget);
    }

    public function testQuickSaleGivesSeventyFivePercentAndCreatesAFreeAgent(): void
    {
        $this->given();
        $player = $this->players->findByTeam(1)[3]; // value 500 000

        $transfer = $this->service->quickSell(1, $player->id);

        self::assertSame(375_000, $transfer->fee);
        self::assertSame(1_375_000, $this->teams->findById(1)?->budget);
        self::assertNull($this->players->findById($player->id)?->teamId);
        self::assertSame(TransferType::QuickSale, $transfer->type);
    }

    public function testQuickSaleIsRefusedAtTheMinimumSquad(): void
    {
        $this->given(1_000_000, TransferService::MIN_SQUAD);

        $this->expectException(TransferException::class);
        $this->service->quickSell(1, $this->players->findByTeam(1)[0]->id);
    }

    public function testListingRequiresOwnPlayerAndPositivePrice(): void
    {
        $this->given();
        $own = $this->players->findByTeam(1)[0];
        $listed = $this->service->listPlayer(1, $own->id, 900_000);
        self::assertTrue($listed->isListed);
        self::assertSame(900_000, $listed->price());

        $delisted = $this->service->delist(1, $own->id);
        self::assertFalse($delisted->isListed);

        try {
            $this->service->listPlayer(1, $own->id, 0);
            self::fail('A zero price must be rejected.');
        } catch (TransferException) {
        }
        $this->expectException(TransferException::class);
        $this->service->listPlayer(1, $this->players->findByTeam(2)[0]->id, 100); // not our player
    }
}
