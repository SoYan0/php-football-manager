<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Synchronizer-token CSRF protection: one random token per session,
 * sent in every form as a hidden field and compared in constant time.
 */
final class Csrf
{
    private const KEY = '_csrf';

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::KEY, $token);
        }

        return $token;
    }

    public function isValid(string $submitted): bool
    {
        $token = $this->session->get(self::KEY);

        return is_string($token) && $token !== '' && hash_equals($token, $submitted);
    }

    /** Called after login so a token issued before login cannot be reused. */
    public function rotate(): void
    {
        $this->session->remove(self::KEY);
    }
}
