<?php

declare(strict_types=1);

$readEnv = static function (
    string $key,
    ?string $default = null,
    bool $trim = true
): string {
    $value = getenv($key);

    if ($value === false) {
        if ($default === null) {
            throw new RuntimeException(
                sprintf('Missing required environment variable: %s', $key)
            );
        }

        return $default;
    }

    return $trim ? trim($value) : $value;
};

$readBool = static function (string $key, bool $default) use ($readEnv): bool {
    $value = strtolower($readEnv($key, $default ? 'true' : 'false'));

    return match ($value) {
        '1', 'true', 'yes', 'on' => true,
        '0', 'false', 'no', 'off' => false,
        default => throw new RuntimeException(
            sprintf('Environment variable %s must be a boolean.', $key)
        ),
    };
};

$readInt = static function (
    string $key,
    int $default,
    int $minimum,
    int $maximum
) use ($readEnv): int {
    $value = $readEnv($key, (string) $default);

    if (!preg_match('/^\d+$/', $value)) {
        throw new RuntimeException(
            sprintf('Environment variable %s must be an integer.', $key)
        );
    }

    $number = (int) $value;

    if ($number < $minimum || $number > $maximum) {
        throw new RuntimeException(
            sprintf(
                'Environment variable %s must be between %d and %d.',
                $key,
                $minimum,
                $maximum
            )
        );
    }

    return $number;
};

$appEnvironment = strtolower($readEnv('APP_ENV', 'development'));

if (!in_array($appEnvironment, ['development', 'testing', 'production'], true)) {
    throw new RuntimeException(
        'APP_ENV must be development, testing, or production.'
    );
}

$appDebug = $readBool('APP_DEBUG', false);

if ($appEnvironment === 'production' && $appDebug) {
    throw new RuntimeException('APP_DEBUG must be false in production.');
}

$appUrl = $readEnv('APP_URL');
$appUrlParts = parse_url($appUrl);

if (
    $appUrlParts === false
    || !isset($appUrlParts['scheme'], $appUrlParts['host'])
    || !in_array($appUrlParts['scheme'], ['http', 'https'], true)
) {
    throw new RuntimeException('APP_URL must be a valid HTTP or HTTPS URL.');
}

$corsOrigins = array_values(
    array_filter(
        array_map(
            static fn (string $origin): string => trim($origin),
            explode(',', $readEnv('CORS_ALLOWED_ORIGINS', ''))
        ),
        static fn (string $origin): bool => $origin !== ''
    )
);

if (in_array('*', $corsOrigins, true)) {
    throw new RuntimeException(
        'Wildcard CORS is not allowed. Configure explicit origins.'
    );
}

$dbConnection = strtolower($readEnv('DB_CONNECTION', 'pgsql'));

if ($dbConnection !== 'pgsql') {
    throw new RuntimeException('DB_CONNECTION must be pgsql.');
}

$dbSslMode = strtolower($readEnv('DB_SSLMODE', 'prefer'));

$allowedSslModes = [
    'disable',
    'allow',
    'prefer',
    'require',
    'verify-ca',
    'verify-full',
];

if (!in_array($dbSslMode, $allowedSslModes, true)) {
    throw new RuntimeException('DB_SSLMODE is not valid.');
}

$dbPassword = $readEnv('DB_PASSWORD', '', false);

if ($appEnvironment === 'production' && $dbPassword === '') {
    throw new RuntimeException(
        'DB_PASSWORD must be configured in production.'
    );
}

$paginationMaximum = $readInt(
    'PAGINATION_MAX_LIMIT',
    100,
    1,
    1000
);

$paginationDefault = $readInt(
    'PAGINATION_DEFAULT_LIMIT',
    20,
    1,
    $paginationMaximum
);

$logLevel = strtolower($readEnv('LOG_LEVEL', 'warning'));

if (!in_array($logLevel, ['debug', 'info', 'warning', 'error'], true)) {
    throw new RuntimeException('LOG_LEVEL is not valid.');
}

return [
    'app' => [
        'name' => $readEnv('APP_NAME', 'PopNote'),
        'environment' => $appEnvironment,
        'debug' => $appDebug,
        'url' => rtrim($appUrl, '/'),
        'timezone' => $readEnv('APP_TIMEZONE', 'UTC'),
    ],

    'cors' => [
        'allowed_origins' => $corsOrigins,
    ],

    'database' => [
        'driver' => 'pgsql',
        'host' => $readEnv('DB_HOST'),
        'port' => $readInt('DB_PORT', 5432, 1, 65535),
        'name' => $readEnv('DB_NAME'),
        'user' => $readEnv('DB_USER'),
        'password' => $dbPassword,
        'sslmode' => $dbSslMode,
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],

    'auth' => [
        'access_token_ttl_seconds' => $readInt(
            'ACCESS_TOKEN_TTL_SECONDS',
            3600,
            300,
            604800
        ),
        'password_min_length' => $readInt(
            'PASSWORD_MIN_LENGTH',
            12,
            8,
            128
        ),
    ],

    'notifications' => [
        'pagination_default_limit' => $paginationDefault,
        'pagination_max_limit' => $paginationMaximum,
        'request_max_body_bytes' => $readInt(
            'REQUEST_MAX_BODY_BYTES',
            1048576,
            1024,
            10485760
        ),
    ],

    'rate_limits' => [
        'login_per_minute' => $readInt(
            'RATE_LIMIT_LOGIN_PER_MINUTE',
            5,
            1,
            1000
        ),
        'register_per_minute' => $readInt(
            'RATE_LIMIT_REGISTER_PER_MINUTE',
            3,
            1,
            1000
        ),
    ],

    'logging' => [
        'level' => $logLevel,
    ],
];