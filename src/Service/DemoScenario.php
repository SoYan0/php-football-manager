<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\MarketSearch;
use App\Model\Position;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use RuntimeException;

/**
 * Brings freshly seeded data to a "mid-season" state for the demo, using only the
 * normal services (so every business rule is applied): a season with seed 42,
 * three weeks played, a few transfers by the demo manager, then three more weeks.
 */
final class DemoScenario
{
    public const SEASON_SEED = 42;
    public const WEEKS_BEFORE_TRANSFERS = 3;
    public const WEEKS_AFTER_TRANSFERS = 3;

    public function __construct(
        private readonly LeagueService $league,
        private readonly TransferService $transfers,
        private readonly UserRepositoryInterface $users,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
    ) {
    }

    /**
     * @return list<string> what was done, for the seed script's output
     */
    public function run(): array
    {
        $log = [];
        $signed = [];
        $season = $this->league->generateSeason(self::SEASON_SEED);
        $log[] = sprintf('Season generated with seed %d (%d weeks).', $season->seed, $season->totalWeeks);

        for ($i = 0; $i < self::WEEKS_BEFORE_TRANSFERS; $i++) {
            $this->league->playNextWeek();
        }
        $log[] = sprintf('Weeks 1-%d played.', self::WEEKS_BEFORE_TRANSFERS);

        $manager = $this->users->findByEmail(Seeder::MANAGER_EMAIL) ?? throw new RuntimeException('Demo manager missing.');
        $club = $this->teams->findByManager($manager->id) ?? throw new RuntimeException('Demo club missing.');

        // 1) Buy the best free-agent forward the club can afford.
        $freeAgent = $this->firstAffordable(new MarketSearch('', Position::Forward, $club->budget, 1, 50, $club->id), true);
        if ($freeAgent !== null) {
            $t = $this->transfers->buy($club->id, $freeAgent);
            $signed[] = $t->playerId;
            $log[] = sprintf('%s bought free agent %s for %s.', $club->name, $t->playerName, money($t->fee));
        }

        // 2) Buy a player another club has put on the transfer list.
        $club = $this->teams->findById($club->id) ?? $club;   // budget after the first purchase
        $budget = $club->budget;
        $listed = $this->firstAffordable(new MarketSearch('', null, $budget, 1, 50, $club->id), false);
        if ($listed !== null) {
            $t = $this->transfers->buy($club->id, $listed);
            $signed[] = $t->playerId;
            $log[] = sprintf('%s bought listed player %s for %s.', $club->name, $t->playerName, money($t->fee));
        }

        // 3) Of the original squad, put the weakest outfield player on the transfer list, quick-sell the second weakest.
        $squad = array_values(array_filter(
            $this->players->findByTeam($club->id),
            static fn ($p): bool => $p->position !== Position::Goalkeeper && !in_array($p->id, $signed, true),
        ));
        usort($squad, static fn ($a, $b): int => [$a->rating, $a->id] <=> [$b->rating, $b->id]);
        if (count($squad) >= 2) {
            $listedOwn = $this->transfers->listPlayer($club->id, $squad[0]->id, max(10_000, $squad[0]->value));
            $log[] = sprintf('%s put %s on the transfer list.', $club->name, $listedOwn->name);
            $t = $this->transfers->quickSell($club->id, $squad[1]->id);
            $log[] = sprintf('%s quick-sold %s for %s.', $club->name, $t->playerName, money($t->fee));
        }

        for ($i = 0; $i < self::WEEKS_AFTER_TRANSFERS; $i++) {
            $this->league->playNextWeek();
        }
        $log[] = sprintf(
            'Weeks %d-%d played.',
            self::WEEKS_BEFORE_TRANSFERS + 1,
            self::WEEKS_BEFORE_TRANSFERS + self::WEEKS_AFTER_TRANSFERS,
        );

        return $log;
    }

    private function firstAffordable(MarketSearch $search, bool $freeAgent): ?int
    {
        foreach ($this->players->searchMarket($search)->players as $player) {
            if ($player->isFreeAgent() === $freeAgent) {
                return $player->id;
            }
        }

        return null;
    }
}
