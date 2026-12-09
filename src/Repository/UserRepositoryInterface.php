<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /** @return list<User> */
    public function all(): array;

    /** Inserts (when id is 0, a new id is assigned) or updates the user. */
    public function save(User $user): User;
}
