<?php

declare(strict_types=1);

namespace PopNote\Core;

use InvalidArgumentException;
use PDO;

final class Database
{
    public static function connect(array $config): PDO
    {
        $driver = $config['driver'] ?? null;

        if ($driver !== 'pgsql') {
            throw new InvalidArgumentException(
                'Only the PostgreSQL database driver is supported.'
            );
        }

        $host = self::requiredString($config, 'host');
        $port = self::requiredInteger($config, 'port');
        $name = self::requiredString($config, 'name');
        $user = self::requiredString($config, 'user');
        $password = (string) ($config['password'] ?? '');
        $sslMode = self::requiredString($config, 'sslmode');

        self::validateDsnPart($host, 'database host');
        self::validateDsnPart($name, 'database name');
        self::validateDsnPart($sslMode, 'database SSL mode');

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $host,
            $port,
            $name,
            $sslMode
        );

        $defaultOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        $options = array_replace(
            $defaultOptions,
            $config['options'] ?? []
        );

        $connection = new PDO(
            $dsn,
            $user,
            $password,
            $options
        );

        $connection->exec("SET TIME ZONE 'UTC'");

        return $connection;
    }

    private static function requiredString(
        array $config,
        string $key
    ): string {
        $value = $config[$key] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(
                sprintf('Database configuration "%s" is required.', $key)
            );
        }

        return trim($value);
    }

    private static function requiredInteger(
        array $config,
        string $key
    ): int {
        $value = $config[$key] ?? null;

        if (!is_int($value) || $value < 1) {
            throw new InvalidArgumentException(
                sprintf(
                    'Database configuration "%s" must be a positive integer.',
                    $key
                )
            );
        }

        return $value;
    }

    private static function validateDsnPart(
        string $value,
        string $description
    ): void {
        if (
            str_contains($value, ';')
            || str_contains($value, "\0")
            || str_contains($value, "\r")
            || str_contains($value, "\n")
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Database %s contains an unsafe character.',
                    $description
                )
            );
        }
    }
}