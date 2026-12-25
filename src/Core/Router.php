<?php

declare(strict_types=1);

namespace PopNote\Core;

use InvalidArgumentException;
use RuntimeException;

final class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     pattern: string,
     *     regex: string,
     *     parameters: array<int, string>,
     *     handler: callable,
     *     static_segments: int
     * }>
     */
    private array $routes = [];

    public function get(string $pattern, callable $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    public function patch(string $pattern, callable $handler): self
    {
        return $this->add('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): self
    {
        return $this->add('DELETE', $pattern, $handler);
    }

    public function options(string $pattern, callable $handler): self
    {
        return $this->add('OPTIONS', $pattern, $handler);
    }

    public function add(
        string $method,
        string $pattern,
        callable $handler
    ): self {
        $method = strtoupper(trim($method));

        if ($method === '') {
            throw new InvalidArgumentException(
                'Route method cannot be empty.'
            );
        }

        if ($pattern === '' || $pattern[0] !== '/') {
            throw new InvalidArgumentException(
                'Route pattern must begin with /.'
            );
        }

        [$regex, $parameters, $staticSegments] =
            $this->compilePattern($pattern);

        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => $regex,
            'parameters' => $parameters,
            'handler' => $handler,
            'static_segments' => $staticSegments,
        ];

        usort(
            $this->routes,
            static function (array $first, array $second): int {
                return $second['static_segments']
                    <=> $first['static_segments'];
            }
        );

        return $this;
    }

    public function dispatch(Request $request): mixed
    {
        $path = $request->path();
        $method = $request->method();
        $pathMatched = false;

        foreach ($this->routes as $route) {
            $matches = [];

            if (
                preg_match($route['regex'], $path, $matches) !== 1
            ) {
                continue;
            }

            $pathMatched = true;

            if ($route['method'] !== $method) {
                continue;
            }

            $parameters = [];

            foreach ($route['parameters'] as $index => $name) {
                $parameters[$name] = rawurldecode(
                    $matches[$index + 1]
                );
            }

            return ($route['handler'])($request, $parameters);
        }

        if ($pathMatched) {
            throw new RuntimeException(
                'HTTP method is not allowed for this route.',
                405
            );
        }

        throw new RuntimeException(
            'Route was not found.',
            404
        );
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: int}
     */
    private function compilePattern(string $pattern): array
    {
        if ($pattern === '/') {
            return ['~^/$~', [], 0];
        }

        $segments = explode('/', trim($pattern, '/'));
        $regexSegments = [];
        $parameters = [];
        $staticSegments = 0;

        foreach ($segments as $segment) {
            if (
                preg_match(
                    '/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/',
                    $segment,
                    $matches
                ) === 1
            ) {
                $parameters[] = $matches[1];
                $regexSegments[] = '([^/]+)';

                continue;
            }

            $staticSegments++;
            $regexSegments[] = preg_quote($segment, '~');
        }

        $regex = '~^/' . implode('/', $regexSegments) . '/?$~';

        return [$regex, $parameters, $staticSegments];
    }
}