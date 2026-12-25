<?php

declare(strict_types=1);

namespace PopNote\Controllers;

use PopNote\Core\Request;
use PopNote\Services\AuthService;
use PopNote\Validation\AuthValidator;
use RuntimeException;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly AuthValidator $authValidator
    ) {
    }

    public function register(
        Request $request,
        array $parameters
    ): array {
        $input = $request->jsonBody();
        $validatedInput = $this->authValidator
            ->validateRegistration($input);

        return $this->authService->register($validatedInput);
    }

    public function login(
        Request $request,
        array $parameters
    ): array {
        $input = $request->jsonBody();
        $validatedInput = $this->authValidator
            ->validateLogin($input);

        return $this->authService->login($validatedInput);
    }

    public function logout(
        Request $request,
        array $parameters
    ): ?array {
        $tokenHash = $request->attribute('auth.token_hash');

        if (!is_string($tokenHash) || $tokenHash === '') {
            throw new RuntimeException(
                'Authentication is required.',
                401
            );
        }

        $this->authService->logoutByHash($tokenHash);

        return null;
    }

    public function changePassword(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);
        $input = $request->jsonBody();

        $validatedInput = $this->authValidator
            ->validatePasswordChange($input);

        return $this->authService->changePassword(
            $userId,
            $validatedInput['current_password'],
            $validatedInput['new_password']
        );
    }

    public function deactivate(
        Request $request,
        array $parameters
    ): ?array {
        $userId = $this->authenticatedUserId($request);

        $this->authService->deactivate($userId);

        return null;
    }

    private function authenticatedUserId(Request $request): int
    {
        $user = $request->attribute('auth.user');

        if (
            !is_array($user)
            || !isset($user['id'])
            || !is_int($user['id'])
        ) {
            throw new RuntimeException(
                'Authentication is required.',
                401
            );
        }

        return $user['id'];
    }
}