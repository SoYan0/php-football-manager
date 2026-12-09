<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\MarketSearch;
use App\Model\Position;
use App\Repository\Json\JsonStore;
use App\Repository\PlayerRepositoryInterface;
use App\Service\Seeder;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\UsesTempDataDir;

/** NFR-03, NFR-04: JSON storage, transactions, market search (FR-17). */
final class JsonStoreTest extends TestCase
{
    use UsesTempDataDir;

    public function testWritesAreSavedAndReadBack(): void
    {
        $store = new JsonStore($this->dataDir);
        $store->write('things', [['id' => 1, 'name' => 'Çağrı']]);

        self::assertSame([['id' => 1, 'name' => 'Çağrı']], (new JsonStore($this->dataDir))->read('things'));
    }

    public function testFailedTransactionIsRolledBack(): void
    {
        $store = new JsonStore($this->dataDir);
        $store->write('things', [['id' => 1]]);

        try {
            $store->transactional(function () use ($store): void {
                $store->write('things', [['id' => 1], ['id' => 2]]);
                $store->write('other', [['id' => 9]]);
                throw new RuntimeException('boom');
            });
        } catch (RuntimeException) {
        }

        self::assertSame([['id' => 1]], $store->read('things'));
        self::assertSame([], $store->read('other'));
        self::assertFileDoesNotExist($this->dataDir . '/other.json');
    }

    public function testInsideATransactionReadsSeeTheBufferedWrites(): void
    {
        $store = new JsonStore($this->dataDir);
        $store->transactional(function () use ($store): void {
            $store->write('things', [['id' => 5]]);
            self::assertSame([['id' => 5]], $store->read('things'));
            self::assertFileDoesNotExist($this->dataDir . '/things.json', 'Nothing is written before commit.');
        });
        self::assertFileExists($this->dataDir . '/things.json');
    }

    public function testCorruptedFileGivesAClearError(): void
    {
        $store = new JsonStore($this->dataDir); // creates the directory
        file_put_contents($this->dataDir . '/broken.json', '{not json');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('corrupted');
        $store->read('broken');
    }

    public function testMarketSearchFiltersByNamePositionAndPrice(): void
    {
        $this->container->get(Seeder::class)->run();
        $players = $this->container->get(PlayerRepositoryInterface::class);

        $all = $players->searchMarket(new MarketSearch(perPage: 1000));
        self::assertGreaterThan(24, $all->total, 'Free agents plus listed players.');
        foreach ($all->players as $p) {
            self::assertTrue($p->isAvailable());
        }

        $forwards = $players->searchMarket(new MarketSearch(position: Position::Forward, maxPrice: 400_000, perPage: 1000));
        foreach ($forwards->players as $p) {
            self::assertSame(Position::Forward, $p->position);
            self::assertLessThanOrEqual(400_000, $p->price());
        }

        $name = $all->players[0]->name;
        $byName = $players->searchMarket(new MarketSearch(name: mb_strtoupper(explode(' ', $name)[1]), perPage: 1000));
        self::assertContains($name, array_map(static fn ($p) => $p->name, $byName->players), 'Search is case-insensitive.');

        $page2 = $players->searchMarket(new MarketSearch(page: 2, perPage: 10));
        self::assertCount(10, $page2->players);
        self::assertSame($all->players[10]->id, $page2->players[0]->id);
    }
}
