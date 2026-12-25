<?php

declare(strict_types=1);

namespace PopNote\Repositories;

use DateTimeInterface;
use PDO;

final class AccessTokenRepository
{
    public function __construct(
        private readonly PDO $connection
    ) {
    }

    public function create(
        int $userId,
        string $tokenHash,
        DateTimeInterface $expiresAt
    ): array {
        $statement = $this->connection->prepare(
            <<<'SQL'
            INSERT INTO access_tokens (
                user_id,
                token_hash,
                expires_at
            )
            VALUES (
                :user_id,
                :token_hash,
                :expires_at
            )
            RETURNING
                id,
                user_id,
                expires_at,
                created_at
            SQL
        );

        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s.uP'),
        ]);

        $token = $statement->fetch();

        return [
            'id' => (int) $token['id'],
            'user_id' => (int) $token['user_id'],
            'expires_at' => (string) $token['expires_at'],
            'created_at' => (string) $token['created_at'],
        ];
    }

    public function findValidToken(string $tokenHash): ?array
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            SELECT
                access_tokens.id AS token_id,
                access_tokens.user_id,
                access_tokens.expires_at,
                users.email,
                users.full_name,
                users.is_active
            FROM access_tokens
            INNER JOIN users
                ON users.id = access_tokens.user_id
            WHERE access_tokens.token_hash = :token_hash
              AND access_tokens.revoked_at IS NULL
              AND access_tokens.expires_at > CURRENT_TIMESTAMP
              AND users.is_active = TRUE
            LIMIT 1
            SQL
        );

        $statement->execute([
            'token_hash' => $tokenHash,
        ]);

        $token = $statement->fetch();

        if ($token === false) {
            return null;
        }

        return [
            'token_id' => (int) $token['token_id'],
            'user_id' => (int) $token['user_id'],
            'expires_at' => (string) $token['expires_at'],
            'user' => [
                'id' => (int) $token['user_id'],
                'email' => (string) $token['email'],
                'full_name' => (string) $token['full_name'],
                'is_active' => filter_var(
                    $token['is_active'],
                    FILTER_VALIDATE_BOOLEAN
                ),
            ],
        ];
    }

    public function touchLastUsed(int $tokenId): void
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE access_tokens
            SET last_used_at = CURRENT_TIMESTAMP
            WHERE id = :id
            SQL
        );

        $statement->bindValue(':id', $tokenId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function revokeByHash(string $tokenHash): bool
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE access_tokens
            SET revoked_at = CURRENT_TIMESTAMP
            WHERE token_hash = :token_hash
              AND revoked_at IS NULL
            SQL
        );

        $statement->execute([
            'token_hash' => $tokenHash,
        ]);

        return $statement->rowCount() === 1;
    }

    public function revokeAllForUser(int $userId): int
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE access_tokens
            SET revoked_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
              AND revoked_at IS NULL
            SQL
        );

        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}