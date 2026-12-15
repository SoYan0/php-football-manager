<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ValidationException;
use App\Model\Player;
use App\Model\Position;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use DomainException;

/**
 * Player management by the administrator (FR-26): add, edit and delete players.
 * The squad limits of the transfer market (14 – 25 players) also apply here.
 */
final class PlayerAdminService
{
    public const MIN_AGE = 16;
    public const MAX_AGE = 40;
    public const MIN_RATING = 40;
    public const MAX_RATING = 99;

    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly PlayerRepositoryInterface $players,
        private readonly TeamRepositoryInterface $teams,
    ) {
    }

    /**
     * @param array<string, string> $input name, position, age, rating, team_id ('' = free agent)
     */
    public function create(array $input): Player
    {
        $data = $this->validate($input);

        return $this->tx->transactional(function () use ($data): Player {
            if ($data['team_id'] !== null) {
                $this->assertRoomIn($data['team_id']);
            }

            return $this->players->save(new Player(
                0,
                $data['team_id'],
                $data['name'],
                $data['position'],
                $data['age'],
                $data['rating'],
                Seeder::marketValue($data['rating'], $data['age']),
            ));
        });
    }

    /**
     * @param array<string, string> $input
     */
    public function update(int $id, array $input): Player
    {
        $data = $this->validate($input);

        return $this->tx->transactional(function () use ($id, $data): Player {
            $player = $this->players->findById($id) ?? throw new DomainException('Oyuncu bulunamadı.');
            if ($player->teamId !== $data['team_id']) {
                if ($player->teamId !== null) {
                    $this->assertCanLeave($player->teamId, $player->name);
                }
                if ($data['team_id'] !== null) {
                    $this->assertRoomIn($data['team_id']);
                }
                $player->isListed = false;       // a listing belongs to the old club
                $player->askingPrice = null;
            }
            $player->name = $data['name'];
            $player->position = $data['position'];
            $player->age = $data['age'];
            $player->rating = $data['rating'];
            $player->teamId = $data['team_id'];
            $player->value = Seeder::marketValue($data['rating'], $data['age']);

            return $this->players->save($player);
        });
    }

    public function delete(int $id): Player
    {
        return $this->tx->transactional(function () use ($id): Player {
            $player = $this->players->findById($id) ?? throw new DomainException('Oyuncu bulunamadı.');
            if ($this->players->hasHistory($id)) {
                throw new DomainException(sprintf(
                    '%s silinemez: maç veya transfer geçmişi var ve bu kayıtlar korunmalıdır. Gerekirse oyuncuyu düzenleyip serbest bırakabilirsiniz.',
                    $player->name,
                ));
            }
            if ($player->teamId !== null) {
                $this->assertCanLeave($player->teamId, $player->name);
            }
            $this->players->delete($id);

            return $player;
        });
    }

    /**
     * @param array<string, string> $input
     * @return array{name: string, position: Position, age: int, rating: int, team_id: int|null}
     */
    private function validate(array $input): array
    {
        $errors = [];
        $name = trim(preg_replace('/\s+/u', ' ', $input['name'] ?? '') ?? '');
        $length = mb_strlen($name);
        if ($length < 2 || $length > 50) {
            $errors['name'] = 'Ad 2–50 karakter olmalıdır.';
        }
        $position = Position::tryFrom($input['position'] ?? '');
        if ($position === null) {
            $errors['position'] = 'Geçerli bir mevki seçin (GK, DEF, MID, FWD).';
        }
        $age = self::intBetween($input['age'] ?? '', self::MIN_AGE, self::MAX_AGE);
        if ($age === null) {
            $errors['age'] = sprintf('Yaş %d ile %d arasında bir tam sayı olmalıdır.', self::MIN_AGE, self::MAX_AGE);
        }
        $rating = self::intBetween($input['rating'] ?? '', self::MIN_RATING, self::MAX_RATING);
        if ($rating === null) {
            $errors['rating'] = sprintf('Güç %d ile %d arasında bir tam sayı olmalıdır.', self::MIN_RATING, self::MAX_RATING);
        }
        $teamInput = $input['team_id'] ?? '';
        $teamId = null;
        if ($teamInput !== '') {
            $teamId = ctype_digit($teamInput) ? (int) $teamInput : 0;
            if ($this->teams->findById($teamId) === null) {
                $errors['team_id'] = 'Seçilen kulüp bulunamadı.';
            }
        }
        if ($errors !== [] || $position === null || $age === null || $rating === null) {
            throw new ValidationException($errors);
        }

        return ['name' => $name, 'position' => $position, 'age' => $age, 'rating' => $rating, 'team_id' => $teamId];
    }

    private function assertRoomIn(int $teamId): void
    {
        if ($this->players->countByTeam($teamId) >= TransferService::MAX_SQUAD) {
            throw new ValidationException(['team_id' => sprintf('Bu kulübün kadrosu dolu (en fazla %d oyuncu).', TransferService::MAX_SQUAD)]);
        }
    }

    private function assertCanLeave(int $teamId, string $playerName): void
    {
        if ($this->players->countByTeam($teamId) <= TransferService::MIN_SQUAD) {
            throw new DomainException(sprintf(
                '%s kulübünden ayrılamaz: bir kulüpte en az %d oyuncu kalmalıdır.',
                $playerName,
                TransferService::MIN_SQUAD,
            ));
        }
    }

    private static function intBetween(string $value, int $min, int $max): ?int
    {
        $value = trim($value);
        if (!ctype_digit($value)) {
            return null;
        }
        $int = (int) $value;

        return $int >= $min && $int <= $max ? $int : null;
    }
}
