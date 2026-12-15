<?php

declare(strict_types=1);

namespace App\Model;

/**
 * One line of the league table. Totals are accumulated by StandingsCalculator.
 */
final class StandingRow
{
    public int $played = 0;
    public int $won = 0;
    public int $drawn = 0;
    public int $lost = 0;
    public int $goalsFor = 0;
    public int $goalsAgainst = 0;
    /** @var list<string> last results, oldest first: W (win), D (draw), L (loss) – FR-27 */
    public array $form = [];

    public const FORM_LENGTH = 5;

    public function __construct(
        public readonly int $teamId,
        public readonly string $teamName,
    ) {
    }

    public function addMatch(int $scored, int $conceded): void
    {
        $this->played++;
        $this->goalsFor += $scored;
        $this->goalsAgainst += $conceded;
        if ($scored > $conceded) {
            $this->won++;
            $result = 'W';
        } elseif ($scored === $conceded) {
            $this->drawn++;
            $result = 'D';
        } else {
            $this->lost++;
            $result = 'L';
        }
        $this->form = array_slice([...$this->form, $result], -self::FORM_LENGTH);
    }

    public function points(): int
    {
        return $this->won * 3 + $this->drawn;
    }

    public function goalDifference(): int
    {
        return $this->goalsFor - $this->goalsAgainst;
    }

    /**
     * @return array<string, int|string|list<string>>
     */
    public function toArray(int $position): array
    {
        return [
            'position' => $position,
            'team_id' => $this->teamId,
            'team' => $this->teamName,
            'played' => $this->played,
            'won' => $this->won,
            'drawn' => $this->drawn,
            'lost' => $this->lost,
            'goals_for' => $this->goalsFor,
            'goals_against' => $this->goalsAgainst,
            'goal_difference' => $this->goalDifference(),
            'points' => $this->points(),
            'form' => $this->form,
        ];
    }
}
