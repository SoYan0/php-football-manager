<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\ValidationException;
use App\Model\Position;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\PlayerAdminService;
use App\Service\Seeder;
use App\Service\TransferService;
use DomainException;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;
use Tests\Support\UsesTempDataDir;

/** FR-26: the administrator adds, edits and deletes players. */
final class PlayerAdminServiceTest extends TestCase
{
    use UsesTempDataDir;

    private PlayerAdminService $service;
    private PlayerRepositoryInterface $players;

    protected function given(int $squadSize = 16): void
    {
        $this->service = $this->container->get(PlayerAdminService::class);
        $this->players = $this->container->get(PlayerRepositoryInterface::class);
        $teams = $this->container->get(TeamRepositoryInterface::class);
        $teams->save(Factory::team(0, 'Alpha'));
        $teams->save(Factory::team(0, 'Beta'));
        foreach ([1 => $squadSize, 2 => 16] as $teamId => $size) {
            foreach (array_slice(Factory::squad($teamId, 70, 0), 0, $size) as $p) {
                $p->id = 0;
                $this->players->save($p);
            }
        }
    }

    /**
     * @param array<string, string> $override
     * @return array<string, string>
     */
    private static function input(array $override = []): array
    {
        return array_merge(['name' => 'Yeni  Oyuncu', 'position' => 'MID', 'age' => '21', 'rating' => '74', 'team_id' => ''], $override);
    }

    public function testCreateAFreeAgentWithCalculatedValue(): void
    {
        $this->given();
        $player = $this->service->create(self::input());

        self::assertGreaterThan(0, $player->id);
        self::assertSame('Yeni Oyuncu', $player->name);   // extra spaces removed
        self::assertNull($player->teamId);
        self::assertSame(Position::Midfielder, $player->position);
        self::assertSame(Seeder::marketValue(74, 21), $player->value);
        self::assertNotNull($this->players->findById($player->id));
    }

    public function testInvalidInputGivesAnErrorPerField(): void
    {
        $this->given();
        try {
            $this->service->create(['name' => 'X', 'position' => 'ST', 'age' => '15', 'rating' => '100', 'team_id' => '99']);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            self::assertSame(['name', 'position', 'age', 'rating', 'team_id'], array_keys($e->errors));
        }
        self::assertCount(32, $this->players->all());
    }

    public function testAgeAndRatingMustBeWholeNumbers(): void
    {
        $this->given();
        $this->expectException(ValidationException::class);
        $this->service->create(self::input(['age' => '20.5', 'rating' => '7e1']));
    }

    public function testCannotAddToAFullSquad(): void
    {
        $this->given();
        for ($i = 16; $i < TransferService::MAX_SQUAD; $i++) {
            $this->service->create(self::input(['team_id' => '1', 'name' => "Ek $i"]));
        }
        self::assertSame(TransferService::MAX_SQUAD, $this->players->countByTeam(1));

        $this->expectException(ValidationException::class);
        $this->service->create(self::input(['team_id' => '1']));
    }

    public function testUpdateChangesFieldsAndMovesTheClub(): void
    {
        $this->given();
        $player = $this->players->findByTeam(1)[3];
        $player->isListed = true;
        $player->askingPrice = 900_000;
        $this->players->save($player);

        $updated = $this->service->update($player->id, self::input(['name' => 'Taşınan', 'rating' => '88', 'team_id' => '2']));

        self::assertSame(2, $updated->teamId);
        self::assertSame(88, $updated->rating);
        self::assertFalse($updated->isListed);           // a listing does not move with the player
        self::assertSame(15, $this->players->countByTeam(1));
        self::assertSame(17, $this->players->countByTeam(2));
    }

    public function testCannotMoveAPlayerOutOfAMinimumSquad(): void
    {
        $this->given(TransferService::MIN_SQUAD);
        $player = $this->players->findByTeam(1)[0];

        $this->expectException(DomainException::class);
        $this->service->update($player->id, self::input(['team_id' => '2']));
    }

    public function testDeleteRemovesAPlayerWithoutHistory(): void
    {
        $this->given();
        $player = $this->players->findByTeam(1)[0];

        $this->service->delete($player->id);

        self::assertNull($this->players->findById($player->id));
        self::assertSame(15, $this->players->countByTeam(1));
    }

    public function testDeleteIsRefusedBelowTheMinimumSquad(): void
    {
        $this->given(TransferService::MIN_SQUAD);
        $player = $this->players->findByTeam(1)[0];

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('en az 14');
        $this->service->delete($player->id);
    }

    public function testPlayerWithTransferHistoryIsKept(): void
    {
        $this->given();
        $player = $this->players->findByTeam(2)[5];
        $player->isListed = true;
        $player->askingPrice = 300_000;
        $this->players->save($player);
        $this->container->get(TransferService::class)->buy(1, $player->id);

        $history = $this->container->get(TransferRepositoryInterface::class)->findByPlayer($player->id);
        self::assertCount(1, $history);
        self::assertSame(2, $history[0]->fromTeamId);
        self::assertSame(1, $history[0]->toTeamId);
        self::assertTrue($this->players->hasHistory($player->id));

        try {
            $this->service->delete($player->id);
            self::fail('Expected a DomainException.');
        } catch (DomainException $e) {
            self::assertStringContainsString('geçmişi', $e->getMessage());
        }
        self::assertNotNull($this->players->findById($player->id));
    }
}
