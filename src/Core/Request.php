<?php

declare(strict_types=1);

namespace PopNote\Core;

use InvalidArgumentException;
use JsonException;

final class Request
{
    private ?array $decodedJsonBody = null;

    /**
     * @var array<string, mixed>
     */
    private array $attributes = [];

    public function __construct(
        private readonly array $server,
        private readonly array $queryParameters = [],
        private readonly string $rawBody = '',
        private readonly int $maxBodyBytes = 1048576
    ) {
        if (strlen($this->rawBody) > $this->maxBodyBytes) {
            throw new InvalidArgumentException(
                'Request body exceeds the maximum allowed size.'
            );
        }
    }

    public static function fromGlobals(int $maxBodyBytes = 1048576): self
    {
        $rawBody = file_get_contents('php://input');

        if ($rawBody === false) {
            $rawBody = '';
        }

        return new self(
            $_SERVER,
            $_GET,
            $rawBody,
            $maxBodyBytes
        );
    }

    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $requestUri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return '/';
        }

        $normalizedPath = '/' . trim(rawurldecode($path), '/');

        return $normalizedPath === '//' ? '/' : $normalizedPath;
    }

    public function header(string $name): ?string
    {
        $normalizedName = strtolower($name);

        $serverKey = 'HTTP_' . strtoupper(
            str_replace('-', '_', $name)
        );

        if (array_key_exists($serverKey, $this->server)) {
            return trim((string) $this->server[$serverKey]);
        }

        if ($normalizedName === 'content-type') {
            return isset($this->server['CONTENT_TYPE'])
                ? trim((string) $this->server['CONTENT_TYPE'])
                : null;
        }

        if ($normalizedName === 'content-length') {
            return isset($this->server['CONTENT_LENGTH'])
                ? trim((string) $this->server['CONTENT_LENGTH'])
                : null;
        }

        if ($normalizedName === 'authorization') {
            if (isset($this->server['REDIRECT_HTTP_AUTHORIZATION'])) {
                return trim(
                    (string) $this->server['REDIRECT_HTTP_AUTHORIZATION']
                );
            }
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();

            foreach ($headers as $headerName => $headerValue) {
                if (strtolower($headerName) === $normalizedName) {
                    return trim((string) $headerValue);
                }
            }
        }

        return null;
    }

    public function bearerToken(): ?string
    {
        $authorization = $this->header('Authorization');

        if ($authorization === null) {
            return null;
        }

        if (
            !preg_match(
                '/^Bearer\s+([A-Za-z0-9\-._~+\/]+=*)$/i',
                $authorization,
                $matches
            )
        ) {
            return null;
        }

        return $matches[1];
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->queryParameters[$key] ?? $default;
    }

    public function queryParameters(): array
    {
        return $this->queryParameters;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function hasBody(): bool
    {
        return $this->rawBody !== '';
    }

    public function jsonBody(): array
    {
        if ($this->decodedJsonBody !== null) {
            return $this->decodedJsonBody;
        }

        if (!$this->hasBody()) {
            $this->decodedJsonBody = [];

            return $this->decodedJsonBody;
        }

        $contentType = strtolower($this->header('Content-Type') ?? '');

        if (!str_starts_with($contentType, 'application/json')) {
            throw new InvalidArgumentException(
                'Content-Type must be application/json.'
            );
        }

        try {
            $decoded = json_decode(
                $this->rawBody,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            throw new InvalidArgumentException(
                'Request body contains invalid JSON.'
            );
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException(
                'JSON request body must be an object.'
            );
        }

        $this->decodedJsonBody = $decoded;

        return $this->decodedJsonBody;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function hasAttribute(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }
}