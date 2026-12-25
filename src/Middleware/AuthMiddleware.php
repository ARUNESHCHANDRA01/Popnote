<?php

declare(strict_types=1);

namespace PopNote\Middleware;

use PopNote\Core\Request;
use PopNote\Repositories\AccessTokenRepository;
use PopNote\Support\TokenGenerator;
use RuntimeException;

final class AuthMiddleware
{
    public function __construct(
        private readonly AccessTokenRepository $tokens,
        private readonly TokenGenerator $tokenGenerator
    ) {
    }

    public function authenticate(Request $request): bool
    {
        $rawToken = $request->bearerToken();

        if ($rawToken === null) {
            throw new RuntimeException(
                'Authentication is required.',
                401
            );
        }

        $tokenHash = $this->tokenGenerator->hash($rawToken);
        $token = $this->tokens->findValidToken($tokenHash);

        if ($token === null) {
            throw new RuntimeException(
                'Authentication token is invalid or expired.',
                401
            );
        }

        $this->tokens->touchLastUsed($token['token_id']);

        $request->setAttribute('auth.user', $token['user']);
        $request->setAttribute('auth.token_id', $token['token_id']);
        $request->setAttribute('auth.token_hash', $tokenHash);

        return true;
    }
}