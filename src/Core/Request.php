<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Immutable wrapper around the HTTP request superglobals.
 */
final class Request
{
    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        public readonly bool $wantsJson = false,
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url(is_string($uri) ? $uri : '/', PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? rawurldecode($path) : '/';
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = BaseUrl::detect($path, is_string($script) ? $script : '');
        BaseUrl::set($base);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

        return new self(
            strtoupper(is_string($method) ? $method : 'GET'),
            BaseUrl::strip($path, $base),
            $_GET,
            $_POST,
            is_string($accept) && str_contains($accept, 'application/json'),
        );
    }

    /**
     * @param array<string, string> $params
     */
    public function withRouteParams(array $params): self
    {
        $clone = clone $this;
        $clone->routeParams = $params;

        return $clone;
    }

    public function routeParam(string $name): string
    {
        return $this->routeParams[$name] ?? '';
    }

    public function routeInt(string $name): int
    {
        return (int) $this->routeParam($name);
    }

    /** Value from the query string, trimmed. */
    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** Value from the POST body, trimmed. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** Raw POST value (not trimmed) – used for passwords. */
    public function rawInput(string $key): string
    {
        $value = $this->post[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /**
     * All POST fields except the ones listed (used to re-fill forms).
     *
     * @param list<string> $except
     * @return array<string, string>
     */
    public function oldInput(array $except = []): array
    {
        $old = [];
        foreach ($this->post as $key => $value) {
            if (is_string($value) && !in_array($key, $except, true)) {
                $old[(string) $key] = $value;
            }
        }

        return $old;
    }
}
