<?php

declare(strict_types=1);

namespace App\Model;

final class User
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $passwordHash,
        public Role $role,
        public string $createdAt,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $r = new Row($data);

        return new self(
            $r->int('id'),
            $r->string('name'),
            $r->string('email'),
            $r->string('password_hash'),
            Role::from($r->string('role')),
            $r->string('created_at'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'password_hash' => $this->passwordHash,
            'role' => $this->role->value,
            'created_at' => $this->createdAt,
        ];
    }
}
