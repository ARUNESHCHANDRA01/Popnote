<?php

declare(strict_types=1);

namespace PopNote\Services;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use PopNote\Repositories\AccessTokenRepository;
use PopNote\Repositories\UserRepository;
use PopNote\Support\TokenGenerator;
use RuntimeException;

final class AuthService
{
    public function __construct(
        private readonly PDO $connection,
        private readonly UserRepository $users,
        private readonly AccessTokenRepository $tokens,
        private readonly TokenGenerator $tokenGenerator,
        private readonly int $tokenTtlSeconds
    ) {
        if ($this->tokenTtlSeconds < 1) {
            throw new RuntimeException(
                'Access-token TTL must be greater than zero.'
            );
        }
    }

    public function register(array $validatedInput): array
    {
        $this->connection->beginTransaction();

        try {
            $passwordHash = password_hash(
                $validatedInput['password'],
                PASSWORD_DEFAULT
            );

            if ($passwordHash === false) {
                throw new RuntimeException(
                    'Password could not be secured.'
                );
            }

            $user = $this->users->create(
                $validatedInput['email'],
                $passwordHash,
                $validatedInput['full_name']
            );

            $token = $this->issueAccessToken((int) $user['id']);

            $this->connection->commit();

            return [
                'user' => $this->publicUser($user),
                'access_token' => $token['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => $token['expires_at'],
            ];
        } catch (PDOException $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            if ($exception->getCode() === '23505') {
                throw new RuntimeException(
                    'An account with this email already exists.',
                    409,
                    $exception
                );
            }

            throw new RuntimeException(
                'Account could not be created.',
                500,
                $exception
            );
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function login(array $validatedInput): array
    {
        $user = $this->users->findByEmail($validatedInput['email']);

        if (
            $user === null
            || !is_string($user['password_hash'])
            || !password_verify(
                $validatedInput['password'],
                $user['password_hash']
            )
            || $user['is_active'] !== true
        ) {
            throw new RuntimeException(
                'Invalid email or password.',
                401
            );
        }

        $this->connection->beginTransaction();

        try {
            if (
                password_needs_rehash(
                    $user['password_hash'],
                    PASSWORD_DEFAULT
                )
            ) {
                $newPasswordHash = password_hash(
                    $validatedInput['password'],
                    PASSWORD_DEFAULT
                );

                if ($newPasswordHash === false) {
                    throw new RuntimeException(
                        'Password could not be secured.'
                    );
                }

                $this->users->updatePasswordHash(
                    (int) $user['id'],
                    $newPasswordHash
                );
            }

            $token = $this->issueAccessToken((int) $user['id']);

            $this->connection->commit();

            return [
                'user' => $this->publicUser($user),
                'access_token' => $token['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => $token['expires_at'],
            ];
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function logoutByHash(string $tokenHash): bool
    {
        return $this->tokens->revokeByHash($tokenHash);
    }

    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword
    ): array {
        $user = $this->users->findById($userId);

        if (
            $user === null
            || !is_string($user['password_hash'])
            || $user['is_active'] !== true
            || !password_verify(
                $currentPassword,
                $user['password_hash']
            )
        ) {
            throw new RuntimeException(
                'Current password is incorrect.',
                401
            );
        }

        $newPasswordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        if ($newPasswordHash === false) {
            throw new RuntimeException(
                'Password could not be secured.'
            );
        }

        $this->connection->beginTransaction();

        try {
            $updated = $this->users->updatePasswordHash(
                $userId,
                $newPasswordHash
            );

            if (!$updated) {
                throw new RuntimeException(
                    'Password could not be changed.',
                    500
                );
            }

            $this->tokens->revokeAllForUser($userId);
            $token = $this->issueAccessToken($userId);

            $this->connection->commit();

            return [
                'access_token' => $token['access_token'],
                'token_type' => 'Bearer',
                'expires_at' => $token['expires_at'],
            ];
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function deactivate(int $userId): void
    {
        $this->connection->beginTransaction();

        try {
            $deactivated = $this->users->deactivate($userId);

            if (!$deactivated) {
                throw new RuntimeException(
                    'Account could not be deactivated.',
                    403
                );
            }

            $this->tokens->revokeAllForUser($userId);

            $this->connection->commit();
        } catch (\Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @return array{
     *     access_token: string,
     *     expires_at: string
     * }
     */
    private function issueAccessToken(int $userId): array
    {
        $rawToken = $this->tokenGenerator->generate();
        $tokenHash = $this->tokenGenerator->hash($rawToken);

        $expiresAt = (new DateTimeImmutable(
            'now',
            new DateTimeZone('UTC')
        ))->modify(sprintf(
            '+%d seconds',
            $this->tokenTtlSeconds
        ));

        $storedToken = $this->tokens->create(
            $userId,
            $tokenHash,
            $expiresAt
        );

        return [
            'access_token' => $rawToken,
            'expires_at' => $storedToken['expires_at'],
        ];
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