<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Player;
use App\Model\Position;
use App\Model\Role;
use App\Model\Team;
use App\Model\User;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TeamRepositoryInterface;
use App\Repository\TransactionManagerInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\Clock\ClockInterface;
use App\Service\Random\SeededRandom;

/**
 * Creates the demo data (FR-04): 10 fictional clubs with 16 players each,
 * 24 free agents, one admin and two managers (the second one has no club yet).
 * The same seed always
 * produces the same data.
 */
final class Seeder
{
    public const ADMIN_EMAIL = 'admin@example.test';
    public const ADMIN_PASSWORD = 'admin12345';
    public const MANAGER_EMAIL = 'manager@example.test';
    public const MANAGER_PASSWORD = 'manager12345';
    /** A second manager without a club, to show claiming a club (FR-05). */
    public const MANAGER2_EMAIL = 'manager2@example.test';
    public const MANAGER2_PASSWORD = 'manager12345';

    /** Test accounts printed by bin/seed.php and listed in the README: role, e-mail, password. */
    public const ACCOUNTS = [
        ['admin', self::ADMIN_EMAIL, self::ADMIN_PASSWORD],
        ['manager', self::MANAGER_EMAIL, self::MANAGER_PASSWORD],
        ['manager', self::MANAGER2_EMAIL, self::MANAGER2_PASSWORD],
    ];

    /** name, short name, city, club level (average rating) */
    private const CLUBS = [
        ['Anatolian Eagles', 'ANE', 'Ankara', 74],
        ['Bosphorus FC', 'BOS', 'Istanbul', 77],
        ['Aegean Stars', 'AEG', 'Izmir', 71],
        ['Black Sea Storm', 'BSS', 'Trabzon', 70],
        ['Capital Athletic', 'CAP', 'Ankara', 66],
        ['Cappadocia SK', 'CAP2', 'Nevsehir', 62],
        ['Taurus Sport', 'TAU', 'Mersin', 64],
        ['Marmara United', 'MAR', 'Bursa', 68],
        ['Euphrates Youth', 'EUP', 'Elazig', 60],
        ['Mediterranean Wave', 'MED', 'Antalya', 67],
    ];

    /** Players per club: 2 GK, 5 DEF, 5 MID, 4 FWD = 16 */
    private const SQUAD_SHAPE = ['GK' => 2, 'DEF' => 5, 'MID' => 5, 'FWD' => 4];

    private const FREE_AGENTS = 24;

    private const FIRST_NAMES = [
        'Ahmet', 'Mehmet', 'Mustafa', 'Emre', 'Burak', 'Can', 'Cem', 'Deniz', 'Efe', 'Emir',
        'Eren', 'Hakan', 'Kaan', 'Kerem', 'Mert', 'Murat', 'Oğuz', 'Onur', 'Ozan', 'Selim',
        'Serkan', 'Sinan', 'Tolga', 'Tuna', 'Umut', 'Volkan', 'Yusuf', 'Barış', 'Arda', 'Berk',
        'Alper', 'Baran', 'Çağrı', 'Doruk', 'Furkan', 'Gökhan', 'İlker', 'Koray', 'Levent', 'Taylan',
    ];

    private const LAST_NAMES = [
        'Yılmaz', 'Kaya', 'Demir', 'Şahin', 'Çelik', 'Yıldız', 'Yıldırım', 'Öztürk', 'Aydın', 'Özdemir',
        'Arslan', 'Doğan', 'Kılıç', 'Aslan', 'Çetin', 'Kara', 'Koç', 'Kurt', 'Özkan', 'Şimşek',
        'Polat', 'Korkmaz', 'Erdoğan', 'Güneş', 'Tekin', 'Aksoy', 'Ünal', 'Bulut', 'Turan', 'Keskin',
        'Uçar', 'Sezer', 'Tuncer', 'Karaca', 'Avcı', 'Bozkurt', 'Erdem', 'Akın', 'Taş', 'Yalçın',
    ];

    /** @var array<string, true> */
    private array $usedNames = [];

    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly UserRepositoryInterface $users,
        private readonly TeamRepositoryInterface $teams,
        private readonly PlayerRepositoryInterface $players,
        private readonly ClockInterface $clock,
    ) {
    }

    public function run(int $seed = 2026): void
    {
        $random = new SeededRandom($seed);
        $this->usedNames = [];

        $this->tx->transactional(function () use ($random): void {
            $now = $this->clock->now()->format(DATE_ATOM);
            $this->users->save(new User(0, 'Lig Yöneticisi', self::ADMIN_EMAIL, password_hash(self::ADMIN_PASSWORD, PASSWORD_DEFAULT), Role::Admin, $now));
            $manager = $this->users->save(new User(0, 'Demo Menajer', self::MANAGER_EMAIL, password_hash(self::MANAGER_PASSWORD, PASSWORD_DEFAULT), Role::Manager, $now));
            $this->users->save(new User(0, 'İkinci Menajer', self::MANAGER2_EMAIL, password_hash(self::MANAGER2_PASSWORD, PASSWORD_DEFAULT), Role::Manager, $now));

            foreach (self::CLUBS as $index => [$name, $short, $city, $level]) {
                $budget = $random->int(15, 40) * 100_000;            // €1.5M – €4.0M
                $team = $this->teams->save(new Team(0, $name, $short, $city, $budget, '4-4-2', $index === 0 ? $manager->id : null));

                foreach (self::SQUAD_SHAPE as $position => $count) {
                    for ($i = 0; $i < $count; $i++) {
                        $player = $this->makePlayer($random, $team->id, Position::from($position), $level);
                        // AI clubs put a few players on the transfer list.
                        if ($index !== 0 && $random->int(1, 100) <= 12) {
                            $player->isListed = true;
                            $player->askingPrice = (int) (round($player->value * $random->int(105, 130) / 100 / 10_000) * 10_000);
                        }
                        $this->players->save($player);
                    }
                }
            }

            $positions = [Position::Goalkeeper, Position::Defender, Position::Defender, Position::Midfielder, Position::Midfielder, Position::Forward];
            for ($i = 0; $i < self::FREE_AGENTS; $i++) {
                $this->players->save($this->makePlayer($random, null, $positions[$i % count($positions)], $random->int(58, 74)));
            }
        });
    }

    /** Market value from rating and age: +9% per rating point above 50; young players cost more. */
    public static function marketValue(int $rating, int $age): int
    {
        $ageFactor = match (true) {
            $age <= 23 => 1.2,
            $age <= 29 => 1.0,
            $age <= 32 => 0.7,
            default => 0.45,
        };
        $value = 50_000 * (1.09 ** ($rating - 50)) * $ageFactor;

        return max(10_000, (int) (round($value / 10_000) * 10_000));
    }

    private function makePlayer(SeededRandom $random, ?int $teamId, Position $position, int $level): Player
    {
        $rating = max(45, min(92, $level + $random->int(-8, 8)));
        $age = $random->int(18, 35);

        return new Player(0, $teamId, $this->uniqueName($random), $position, $age, $rating, self::marketValue($rating, $age));
    }

    private function uniqueName(SeededRandom $random): string
    {
        do {
            $name = self::FIRST_NAMES[$random->int(0, count(self::FIRST_NAMES) - 1)]
                . ' ' . self::LAST_NAMES[$random->int(0, count(self::LAST_NAMES) - 1)];
        } while (isset($this->usedNames[$name]));
        $this->usedNames[$name] = true;

        return $name;
    }
}
