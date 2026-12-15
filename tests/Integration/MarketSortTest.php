<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controller\TransferController;
use App\Core\Request;
use App\Model\MarketSearch;
use App\Model\MarketSort;
use App\Model\Player;
use App\Model\Position;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Tests\Support\Factory;
use Tests\Support\UsesTempDataDir;

/** FR-30: market sort orders give the same order on JSON and MySQL. */
final class MarketSortTest extends TestCase
{
    use UsesTempDataDir;

    /** @return list<string> names in market order */
    private function names(MarketSort $sort): array
    {
        $page = $this->container->get(PlayerRepositoryInterface::class)
            ->searchMarket(new MarketSearch('', null, null, 1, 50, null, $sort));

        return array_map(static fn (Player $p): string => $p->name, $page->players);
    }

    protected function seedMarket(): void
    {
        $this->container->get(TeamRepositoryInterface::class)->save(Factory::team(0, 'Club'));
        $players = $this->container->get(PlayerRepositoryInterface::class);
        // name, age, rating, value (free agents) – listed players use asking price
        foreach ([['Ahmet', 30, 80, 900_000], ['Burak', 19, 70, 300_000], ['Cem', 24, 80, 700_000], ['Deniz', 22, 60, 100_000]] as [$name, $age, $rating, $value]) {
            $players->save(new Player(0, null, $name, Position::Midfielder, $age, $rating, $value));
        }
        $listed = new Player(0, 1, 'Emre', Position::Forward, 27, 75, 400_000);
        $listed->isListed = true;
        $listed->askingPrice = 1_200_000;
        $players->save($listed);
    }

    public function testEverySortOrder(): void
    {
        $this->seedMarket();

        self::assertSame(['Cem', 'Ahmet', 'Emre', 'Burak', 'Deniz'], $this->names(MarketSort::Rating));
        self::assertSame(['Deniz', 'Burak', 'Cem', 'Ahmet', 'Emre'], $this->names(MarketSort::PriceAsc));
        self::assertSame(['Emre', 'Ahmet', 'Cem', 'Burak', 'Deniz'], $this->names(MarketSort::PriceDesc));
        self::assertSame(['Burak', 'Deniz', 'Cem', 'Emre', 'Ahmet'], $this->names(MarketSort::Youngest));
    }

    public function testSortFromTheRequestIsWhitelisted(): void
    {
        [$search, $errors] = TransferController::searchFromRequest(new Request('GET', '/transfers', ['sort' => 'price_asc']), null);
        self::assertSame(MarketSort::PriceAsc, $search->sort);
        self::assertSame([], $errors);

        [$search, $errors] = TransferController::searchFromRequest(new Request('GET', '/transfers', ['sort' => 'rating; DROP TABLE players']), null);
        self::assertSame(MarketSort::Rating, $search->sort);   // falls back to the default
        self::assertSame(['Bilinmeyen sıralama.'], $errors);
    }
}
