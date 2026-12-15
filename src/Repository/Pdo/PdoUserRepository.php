<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\ValidationException;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use PDOException;

final class PdoUserRepository implements UserRepositoryInterface
{
    private const COLUMNS = 'id, name, email, password_hash, role, created_at';

    public function __construct(private readonly Database $db)
    {
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM users WHERE id = ?', [$id]);

        return $row === null ? null : $this->map($row);
    }

    public function findByEmail(string $email): ?User
    {
        $row = $this->db->one('SELECT ' . self::COLUMNS . ' FROM users WHERE email = ?', [mb_strtolower(trim($email))]);

        return $row === null ? null : $this->map($row);
    }

    public function all(): array
    {
        return array_map($this->map(...), $this->db->all('SELECT ' . self::COLUMNS . ' FROM users ORDER BY id'));
    }

    public function save(User $user): User
    {
        $params = [
            'name' => $user->name,
            'email' => $user->email,
            'hash' => $user->passwordHash,
            'role' => $user->role->value,
            'created' => $this->db->toDateTime($user->createdAt),
        ];
        try {
            if ($user->id === 0) {
                $this->db->run(
                    'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (:name, :email, :hash, :role, :created)',
                    $params,
                );
                $user->id = $this->db->lastId();
            } else {
                $this->db->run(
                    'UPDATE users SET name = :name, email = :email, password_hash = :hash, role = :role, created_at = :created WHERE id = :id',
                    $params + ['id' => $user->id],
                );
            }
        } catch (PDOException $e) {
            // Two registrations with the same e-mail at the same moment: the UNIQUE key decides.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new ValidationException(['email' => 'This e-mail is already registered.']);
            }
            throw $e;
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function map(array $row): User
    {
        $row['created_at'] = $this->db->fromDateTime($row['created_at']);

        return User::fromArray($row);
    }
}
