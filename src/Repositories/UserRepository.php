<?php

declare(strict_types=1);

namespace PopNote\Repositories;

use DateTimeImmutable;
use PDO;

final class UserRepository
{
    public function __construct(
        private readonly PDO $connection
    ) {
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            SELECT
                id,
                email,
                password_hash,
                full_name,
                is_active,
                deactivated_at,
                created_at,
                updated_at
            FROM users
            WHERE LOWER(email) = LOWER(:email)
            LIMIT 1
            SQL
        );

        $statement->execute([
            'email' => $email,
        ]);

        $user = $statement->fetch();

        return $user === false ? null : $this->mapUser($user);
    }

    public function findById(int $userId): ?array
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            SELECT
                id,
                email,
                password_hash,
                full_name,
                is_active,
                deactivated_at,
                created_at,
                updated_at
            FROM users
            WHERE id = :id
            LIMIT 1
            SQL
        );

        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $user = $statement->fetch();

        return $user === false ? null : $this->mapUser($user);
    }

    public function create(
        string $email,
        string $passwordHash,
        string $fullName
    ): array {
        $statement = $this->connection->prepare(
            <<<'SQL'
            INSERT INTO users (
                email,
                password_hash,
                full_name
            )
            VALUES (
                :email,
                :password_hash,
                :full_name
            )
            RETURNING
                id,
                email,
                full_name,
                is_active,
                created_at,
                updated_at
            SQL
        );

        $statement->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
        ]);

        return $this->mapUser($statement->fetch());
    }

    public function updateFullName(
        int $userId,
        string $fullName
    ): ?array {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE users
            SET full_name = :full_name
            WHERE id = :id
              AND is_active = TRUE
            RETURNING
                id,
                email,
                full_name,
                is_active,
                created_at,
                updated_at
            SQL
        );

        $statement->execute([
            'id' => $userId,
            'full_name' => $fullName,
        ]);

        $user = $statement->fetch();

        return $user === false ? null : $this->mapUser($user);
    }

    public function updatePasswordHash(
        int $userId,
        string $passwordHash
    ): bool {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE users
            SET password_hash = :password_hash
            WHERE id = :id
              AND is_active = TRUE
            SQL
        );

        $statement->execute([
            'id' => $userId,
            'password_hash' => $passwordHash,
        ]);

        return $statement->rowCount() === 1;
    }

    public function deactivate(int $userId): bool
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE users
            SET
                is_active = FALSE,
                deactivated_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND is_active = TRUE
            SQL
        );

        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    private function mapUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'password_hash' => $user['password_hash'] ?? null,
            'full_name' => (string) $user['full_name'],
            'is_active' => filter_var(
                $user['is_active'],
                FILTER_VALIDATE_BOOLEAN
            ),
            'deactivated_at' => $user['deactivated_at'] ?? null,
            'created_at' => (string) $user['created_at'],
            'updated_at' => (string) $user['updated_at'],
        ];
    }
}