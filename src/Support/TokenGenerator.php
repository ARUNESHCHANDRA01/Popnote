<?php

declare(strict_types=1);

namespace PopNote\Support;

use InvalidArgumentException;

final class TokenGenerator
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function hash(string $rawToken): string
    {
        if ($rawToken === '') {
            throw new InvalidArgumentException(
                'Cannot hash an empty token.'
            );
        }

        return hash('sha256', $rawToken);
    }
}