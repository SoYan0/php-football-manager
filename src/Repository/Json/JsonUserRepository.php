<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Model\User;
use App\Repository\UserRepositoryInterface;

final class JsonUserRepository implements UserRepositoryInterface
{
    private const COLLECTION = 'users';

    public function __construct(private readonly JsonStore $store)
    {
    }

    public function findById(int $id): ?User
    {
        foreach ($this->all() as $user) {
            if ($user->id === $id) {
                return $user;
            }
        }

        return null;
    }

    public function findByEmail(string $email): ?User
    {
        $email = mb_strtolower(trim($email));
        foreach ($this->all() as $user) {
            if ($user->email === $email) {
                return $user;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_map(User::fromArray(...), $this->store->read(self::COLLECTION));
    }

    public function save(User $user): User
    {
        return $this->store->transactional(function () use ($user): User {
            $rows = $this->store->read(self::COLLECTION);
            if ($user->id === 0) {
                $user->id = IdGenerator::next($rows);
            }
            $rows = IdGenerator::upsert($rows, $user->toArray());
            $this->store->write(self::COLLECTION, $rows);

            return $user;
        });
    }
}
