<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ValidationException;
use App\Model\Lineup;
use App\Model\Player;
use App\Model\Team;
use App\Model\User;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Service\Formation\FormationRegistry;
use DomainException;

/**
 * Club ownership, squads and formations (FR-05 … FR-07).
 */
final class TeamService
{
    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
        private readonly FormationRegistry $formations,
        private readonly LineupSelector $selector,
    ) {
    }

    public function claim(User $user, int $teamId): Team
    {
        if ($user->isAdmin()) {
            throw new DomainException('Yöneticiler ligi yönetir; kulüp yönetemez.');
        }

        return $this->tx->transactional(function () use ($user, $teamId): Team {
            $current = $this->teams->findByManager($user->id);
            if ($current !== null) {
                throw new DomainException('Zaten ' . $current->name . ' kulübünü yönetiyorsunuz.');
            }
            $team = $this->teams->findById($teamId) ?? throw new DomainException('Kulüp bulunamadı.');
            if ($team->managerId !== null) {
                throw new DomainException($team->name . ' already has a manager.');
            }
            $team->managerId = $user->id;

            return $this->teams->save($team);
        });
    }

    public function setFormation(int $teamId, string $formation): Team
    {
        if (!$this->formations->has($formation)) {
            throw new ValidationException(['formation' => 'Listelenen dizilişlerden birini seçin.']);
        }

        return $this->tx->transactional(function () use ($teamId, $formation): Team {
            $team = $this->teams->findById($teamId) ?? throw new DomainException('Kulüp bulunamadı.');
            $team->formation = $formation;

            return $this->teams->save($team);
        });
    }

    /**
     * Squad ordered by position (GK, DEF, MID, FWD), then rating.
     *
     * @return list<Player>
     */
    public function squad(int $teamId): array
    {
        $squad = $this->players->findByTeam($teamId);
        usort($squad, static fn (Player $a, Player $b): int
            => [$a->position->order(), $b->rating, $a->name] <=> [$b->position->order(), $a->rating, $b->name]);

        return $squad;
    }

    public function lineup(Team $team): ?Lineup
    {
        $formation = $this->formations->has($team->formation)
            ? $this->formations->get($team->formation)
            : $this->formations->get(FormationRegistry::DEFAULT);
        try {
            return $this->selector->select($this->players->findByTeam($team->id), $formation);
        } catch (DomainException) {
            return null;
        }
    }
}
