<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\GoalEvent;
use App\Model\Lineup;
use App\Model\Player;
use App\Model\Team;
use App\Model\TeamStrength;
use App\Service\Formation\FormationRegistry;
use App\Service\Random\RandomGeneratorInterface;
use App\Service\Random\SeededRandom;

/**
 * Probabilistic, seedable match simulation (FR-11, FR-12).
 *
 *   attackPower  = (0.6 * attack + 0.4 * midfield) * homeAdvantage
 *   defencePower =  0.7 * defence + 0.3 * goalkeeping            (opponent)
 *   lambda       = 1.2 * (attackPower / defencePower) ^ 2.2      clamped to [0.15, 4.5]
 *   goals        ~ Poisson(lambda)
 *
 * The same seed and the same line-ups always give the same score and events,
 * because every random number comes from one SeededRandom created from the seed.
 */
final class MatchSimulator
{
    public const BASE_GOALS = 1.2;
    public const HOME_ADVANTAGE = 1.05;
    public const EXPONENT = 2.2;
    public const MIN_LAMBDA = 0.15;
    public const MAX_LAMBDA = 4.5;
    public const MAX_GOALS = 10;

    public function __construct(
        private readonly FormationRegistry $formations,
        private readonly LineupSelector $selector,
    ) {
    }

    /**
     * @param list<Player> $homeSquad
     * @param list<Player> $awaySquad
     */
    public function simulate(Team $home, array $homeSquad, Team $away, array $awaySquad, int $seed): SimulationOutcome
    {
        $homeLineup = $this->selector->select($homeSquad, $this->formationOf($home));
        $awayLineup = $this->selector->select($awaySquad, $this->formationOf($away));

        $random = new SeededRandom($seed);
        $homeLambda = self::expectedGoals($homeLineup->strength, $awayLineup->strength, self::HOME_ADVANTAGE);
        $awayLambda = self::expectedGoals($awayLineup->strength, $homeLineup->strength, 1.0);

        $homeGoals = self::poisson($homeLambda, $random);
        $awayGoals = self::poisson($awayLambda, $random);

        $events = [
            ...$this->goalEvents($home->id, $homeLineup, $homeGoals, $random),
            ...$this->goalEvents($away->id, $awayLineup, $awayGoals, $random),
        ];
        // Stable order: by minute, home goals before away goals in the same minute.
        usort($events, static fn (GoalEvent $a, GoalEvent $b): int
            => [$a->minute, $a->teamId === $home->id ? 0 : 1] <=> [$b->minute, $b->teamId === $home->id ? 0 : 1]);

        return new SimulationOutcome($homeGoals, $awayGoals, $events, $homeLineup, $awayLineup, $homeLambda, $awayLambda);
    }

    /** Expected goals of the attacking side against the defending side. */
    public static function expectedGoals(TeamStrength $attacking, TeamStrength $defending, float $advantage): float
    {
        $attackPower = (0.6 * $attacking->attack + 0.4 * $attacking->midfield) * $advantage;
        $defencePower = 0.7 * $defending->defence + 0.3 * $defending->goalkeeping;
        if ($defencePower <= 0.0) {
            return self::MAX_LAMBDA;
        }
        $lambda = self::BASE_GOALS * (($attackPower / $defencePower) ** self::EXPONENT);

        return max(self::MIN_LAMBDA, min(self::MAX_LAMBDA, $lambda));
    }

    /**
     * Knuth's algorithm: multiply uniform numbers until the product drops below e^-lambda.
     */
    public static function poisson(float $lambda, RandomGeneratorInterface $random): int
    {
        $limit = exp(-$lambda);
        $k = 0;
        $product = 1.0;
        do {
            $k++;
            $product *= $random->float();
        } while ($product > $limit && $k <= self::MAX_GOALS);

        return min($k - 1, self::MAX_GOALS);
    }

    /**
     * @return list<GoalEvent>
     */
    private function goalEvents(int $teamId, Lineup $lineup, int $goals, RandomGeneratorInterface $random): array
    {
        $events = [];
        for ($i = 0; $i < $goals; $i++) {
            $minute = $random->int(1, 90);
            $scorer = $this->pickScorer($lineup, $random);
            $events[] = new GoalEvent($minute, $teamId, $scorer->id, $scorer->name);
        }

        return $events;
    }

    /**
     * Weighted random choice: weight = position weight (FWD 5, MID 3, DEF 1, GK 0) * rating.
     */
    private function pickScorer(Lineup $lineup, RandomGeneratorInterface $random): Player
    {
        $weights = [];
        $total = 0;
        foreach ($lineup->players as $player) {
            $weight = $lineup->slotOf($player)->scoringWeight() * $player->rating;
            $weights[] = [$player, $weight];
            $total += $weight;
        }
        $ticket = $random->int(1, max(1, $total));
        foreach ($weights as [$player, $weight]) {
            $ticket -= $weight;
            if ($ticket <= 0) {
                return $player;
            }
        }

        return $lineup->players[count($lineup->players) - 1];
    }

    private function formationOf(Team $team): Formation\FormationStrategyInterface
    {
        return $this->formations->has($team->formation)
            ? $this->formations->get($team->formation)
            : $this->formations->get(FormationRegistry::DEFAULT);
    }
}
