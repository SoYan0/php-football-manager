<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router: maps "METHOD /path/{param}" to a controller method.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: array{class-string, string}}> */
    private array $routes = [];

    /**
     * @param class-string $controller
     */
    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    /**
     * @param class-string $controller
     */
    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    /**
     * @param class-string $controller
     */
    public function add(string $method, string $path, string $controller, string $action): void
    {
        // "/teams/{id}" -> "#^/teams/(?P<id>[0-9]+)$#"  (route params are numeric IDs)
        $regex = preg_replace('#\{([a-z]+)\}#', '(?P<$1>[0-9]+)', $path);
        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => [$controller, $action],
        ];
    }

    /**
     * Finds the matching route.
     *
     * @return array{handler: array{class-string, string}, params: array<string, string>}
     * @throws HttpException 404 when no path matches, 405 when the method is wrong
     */
    public function match(string $method, string $path): array
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) !== 1) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return ['handler' => $route['handler'], 'params' => $params];
        }

        if ($pathMatched) {
            throw new HttpException(405, 'Method not allowed.');
        }
        throw HttpException::notFound();
    }
}
