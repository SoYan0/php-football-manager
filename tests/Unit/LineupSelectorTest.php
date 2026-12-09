<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Position;
use App\Service\Formation\Formation433;
use App\Service\Formation\Formation442;
use App\Service\Formation\FormationRegistry;
use App\Service\LineupSelector;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;

/** FR-07: starting XI selection and formation strategies. */
final class LineupSelectorTest extends TestCase
{
    public function testPicksTheBestPlayersForEachPosition(): void
    {
        $squad = Factory::squad(1, 60);
        $squad[1]->rating = 90;   // second goalkeeper is better
        $squad[15]->rating = 88;  // last forward is the best forward

        $lineup = (new LineupSelector())->select($squad, new Formation442());

        self::assertCount(11, $lineup->players);
        self::assertContains(2, $lineup->playerIds(), 'Best goalkeeper must start.');
        self::assertNotContains(1, $lineup->playerIds(), 'Only one goalkeeper starts.');
        self::assertContains(16, $lineup->playerIds());
        self::assertSame([], $lineup->outOfPosition);

        $count = array_count_values(array_map(static fn ($p) => $lineup->slotOf($p)->value, $lineup->players));
        self::assertSame(['GK' => 1, 'DEF' => 4, 'MID' => 4, 'FWD' => 2], $count);
    }

    public function testFillsMissingPositionsWithPenalty(): void
    {
        // Only one real forward, but 4-3-3 needs three.
        $squad = [Factory::player(1, 1, Position::Goalkeeper, 70)];
        for ($i = 2; $i <= 8; $i++) {
            $squad[] = Factory::player($i, 1, Position::Defender, 70);
        }
        for ($i = 9; $i <= 12; $i++) {
            $squad[] = Factory::player($i, 1, Position::Midfielder, 70);
        }
        $squad[] = Factory::player(13, 1, Position::Forward, 70);

        $lineup = (new LineupSelector())->select($squad, new Formation433());

        self::assertCount(2, $lineup->outOfPosition);
        // Attack = (70 + 2 * 70 * 0.85) / 3, then 4-3-3 gives +10%.
        self::assertEqualsWithDelta((70 + 2 * 59.5) / 3 * 1.10, $lineup->strength->attack, 0.001);
    }

    public function testNeedsAtLeastElevenPlayers(): void
    {
        $this->expectException(DomainException::class);
        (new LineupSelector())->select(array_slice(Factory::squad(1), 0, 10), new Formation442());
    }

    public function testFormationStrategiesChangeStrength(): void
    {
        $registry = FormationRegistry::withDefaults();
        $squad = Factory::squad(1, 70);
        $selector = new LineupSelector();

        $balanced = $selector->select($squad, $registry->get('4-4-2'))->strength;
        $attacking = $selector->select($squad, $registry->get('4-3-3'))->strength;
        $defensive = $selector->select($squad, $registry->get('5-3-2'))->strength;

        self::assertGreaterThan($balanced->attack, $attacking->attack);
        self::assertLessThan($balanced->defence, $attacking->defence);
        self::assertGreaterThan($balanced->defence, $defensive->defence);
        self::assertLessThan($balanced->attack, $defensive->attack);
    }

    public function testEveryFormationHasTenOutfieldSlotsAndUnknownKeysFail(): void
    {
        $registry = FormationRegistry::withDefaults();
        foreach ($registry->all() as $formation) {
            self::assertSame(10, array_sum($formation->slots()), $formation->key());
        }
        self::assertFalse($registry->has('3-3-4'));
        $this->expectException(InvalidArgumentException::class);
        $registry->get('3-3-4');
    }
}
