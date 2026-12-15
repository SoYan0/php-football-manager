<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\ValidationException;
use App\Model\Role;
use App\Model\User;
use App\Repository\TransactionManagerInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\Clock\ClockInterface;

/**
 * Registration and login (FR-01, FR-02).
 */
final class AuthService
{
    public const MIN_PASSWORD = 8;
    public const MAX_PASSWORD = 72; // bcrypt only uses the first 72 bytes

    /** Hash checked when the e-mail is unknown, so a wrong e-mail takes as long as a wrong password. */
    private const DUMMY_HASH = '$2y$12$Ef.dr/ejfHEoeaEGqrBVUuttL8TExAYcCO4MZ9x/TzmF/CaD9HOCy';

    public function __construct(
        private readonly TransactionManagerInterface $tx,
        private readonly UserRepositoryInterface $users,
        private readonly ClockInterface $clock,
    ) {
    }

    public function register(string $name, string $email, string $password, string $confirmation): User
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));
        $errors = [];

        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 50) {
            $errors['name'] = 'Ad 2–50 karakter olmalıdır.';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Geçerli bir e-posta adresi girin.';
        }
        if (strlen($password) < self::MIN_PASSWORD || strlen($password) > self::MAX_PASSWORD) {
            $errors['password'] = sprintf('Şifre %d–%d karakter olmalıdır.', self::MIN_PASSWORD, self::MAX_PASSWORD);
        } elseif (!hash_equals($password, $confirmation)) {
            $errors['password_confirmation'] = 'Şifreler eşleşmiyor.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->tx->transactional(function () use ($name, $email, $password): User {
            if ($this->users->findByEmail($email) !== null) {
                throw new ValidationException(['email' => 'Bu e-posta adresi zaten kayıtlı.']);
            }

            return $this->users->save(new User(
                0,
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                Role::Manager,
                $this->clock->now()->format(DATE_ATOM),
            ));
        });
    }

    /** Returns the user when the credentials are correct, otherwise null. */
    public function attempt(string $email, string $password): ?User
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        $valid = password_verify($password, $user === null ? self::DUMMY_HASH : $user->passwordHash);
        if ($user === null || !$valid) {
            return null;
        }
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $user->passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $this->users->save($user);
        }

        return $user;
    }
}
