<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper over $_SESSION with flash messages and old form input.
 */
final class Session
{
    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('fmsess');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,      // JavaScript cannot read the cookie
            'samesite' => 'Lax',     // extra CSRF protection
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** New session ID after login to prevent session fixation. */
    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Releases the session lock so parallel AJAX requests are not queued.
     * Must be called after the last session write.
     */
    public function writeClose(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public function flash(string $type, string $message): void
    {
        $flashes = $this->get('_flash', []);
        $flashes = is_array($flashes) ? $flashes : [];
        $flashes[] = ['type' => $type, 'message' => $message];
        $this->set('_flash', $flashes);
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public function takeFlashes(): array
    {
        $flashes = $this->get('_flash', []);
        $this->remove('_flash');
        $result = [];
        if (is_array($flashes)) {
            foreach ($flashes as $flash) {
                if (is_array($flash) && is_string($flash['type'] ?? null) && is_string($flash['message'] ?? null)) {
                    $result[] = ['type' => $flash['type'], 'message' => $flash['message']];
                }
            }
        }

        return $result;
    }

    /**
     * Stores the submitted values and errors of a failed form for the next request.
     *
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    public function flashForm(array $old, array $errors): void
    {
        $this->set('_old', $old);
        $this->set('_errors', $errors);
    }

    /**
     * @return array{old: array<string, string>, errors: array<string, string>}
     */
    public function takeForm(): array
    {
        $old = $this->get('_old', []);
        $errors = $this->get('_errors', []);
        $this->remove('_old');
        $this->remove('_errors');

        return [
            'old' => is_array($old) ? array_filter($old, 'is_string') : [],
            'errors' => is_array($errors) ? array_filter($errors, 'is_string') : [],
        ];
    }
}
