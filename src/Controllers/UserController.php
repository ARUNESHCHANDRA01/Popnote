<?php

declare(strict_types=1);

namespace PopNote\Controllers;

use PopNote\Core\Request;
use PopNote\Repositories\UserRepository;
use PopNote\Validation\UserValidator;
use RuntimeException;

final class UserController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserValidator $validator
    ) {
    }

    public function me(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);
        $user = $this->users->findById($userId);

        if ($user === null || $user['is_active'] !== true) {
            throw new RuntimeException(
                'User profile was not found.',
                404
            );
        }

        return $this->publicUser($user);
    }

    public function updateProfile(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);
        $input = $request->jsonBody();
        $validatedInput = $this->validator
            ->validateProfileUpdate($input);

        $user = $this->users->updateFullName(
            $userId,
            $validatedInput['full_name']
        );

        if ($user === null) {
            throw new RuntimeException(
                'User profile could not be updated.',
                404
            );
        }

        return $this->publicUser($user);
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

    private function publicUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'full_name' => (string) $user['full_name'],
            'is_active' => (bool) $user['is_active'],
            'created_at' => (string) $user['created_at'],
            'updated_at' => (string) $user['updated_at'],
        ];
    }
}