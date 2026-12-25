<?php

declare(strict_types=1);

namespace PopNote\Repositories;

use DateTimeInterface;
use JsonException;
use PDO;

final class NotificationRepository
{
    public function __construct(
        private readonly PDO $connection
    ) {
    }

    public function create(
        int $recipientUserId,
        string $type,
        string $title,
        string $message,
        ?int $relatedEntityId = null,
        ?string $relatedEntityType = null,
        ?string $actionUrl = null,
        ?string $metadataJson = null,
        ?DateTimeInterface $expiresAt = null
    ): array {
        $statement = $this->connection->prepare(
            <<<'SQL'
            INSERT INTO notifications (
                recipient_user_id,
                type,
                title,
                message,
                related_entity_id,
                related_entity_type,
                action_url,
                metadata,
                expires_at
            )
            VALUES (
                :recipient_user_id,
                :type,
                :title,
                :message,
                :related_entity_id,
                :related_entity_type,
                :action_url,
                CAST(:metadata AS JSONB),
                :expires_at
            )
            RETURNING
                id,
                recipient_user_id,
                type,
                title,
                message,
                related_entity_id,
                related_entity_type,
                action_url,
                metadata,
                is_read,
                created_at,
                read_at,
                expires_at
            SQL
        );

        $statement->bindValue(
            ':recipient_user_id',
            $recipientUserId,
            PDO::PARAM_INT
        );

        $statement->bindValue(':type', $type, PDO::PARAM_STR);
        $statement->bindValue(':title', $title, PDO::PARAM_STR);
        $statement->bindValue(':message', $message, PDO::PARAM_STR);

        $this->bindNullableInteger(
            $statement,
            ':related_entity_id',
            $relatedEntityId
        );

        $this->bindNullableString(
            $statement,
            ':related_entity_type',
            $relatedEntityType
        );

        $this->bindNullableString(
            $statement,
            ':action_url',
            $actionUrl
        );

        $this->bindNullableString(
            $statement,
            ':metadata',
            $metadataJson
        );

        $this->bindNullableString(
            $statement,
            ':expires_at',
            $expiresAt?->format('Y-m-d H:i:s.uP')
        );

        $statement->execute();

        return $this->mapNotification($statement->fetch());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(
        int $userId,
        bool $unreadOnly,
        int $limit,
        int $offset
    ): array {
        $unreadCondition = $unreadOnly
            ? 'AND is_read = FALSE'
            : '';

        $statement = $this->connection->prepare(
            <<<SQL
            SELECT
                {$this->selectColumns()}
            FROM notifications
            WHERE recipient_user_id = :recipient_user_id
              AND (
                  expires_at IS NULL
                  OR expires_at > CURRENT_TIMESTAMP
              )
              {$unreadCondition}
            ORDER BY created_at DESC, id DESC
            LIMIT :limit
            OFFSET :offset
            SQL
        );

        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $notifications = [];

        while ($row = $statement->fetch()) {
            $notifications[] = $this->mapNotification($row);
        }

        return $notifications;
    }

    public function countForUser(
        int $userId,
        bool $unreadOnly = true
    ): int {
        $unreadCondition = $unreadOnly
            ? 'AND is_read = FALSE'
            : '';

        $statement = $this->connection->prepare(
            <<<SQL
            SELECT COUNT(*)::INT
            FROM notifications
            WHERE recipient_user_id = :recipient_user_id
              AND (
                  expires_at IS NULL
                  OR expires_at > CURRENT_TIMESTAMP
              )
              {$unreadCondition}
            SQL
        );

        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function findForUser(
        int $notificationId,
        int $userId
    ): ?array {
        $statement = $this->connection->prepare(
            <<<SQL
            SELECT
                {$this->selectColumns()}
            FROM notifications
            WHERE id = :id
              AND recipient_user_id = :recipient_user_id
              AND (
                  expires_at IS NULL
                  OR expires_at > CURRENT_TIMESTAMP
              )
            LIMIT 1
            SQL
        );

        $statement->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->execute();

        $notification = $statement->fetch();

        return $notification === false
            ? null
            : $this->mapNotification($notification);
    }

    public function markAsRead(
        int $notificationId,
        int $userId
    ): ?array {
        $statement = $this->connection->prepare(
            <<<SQL
            UPDATE notifications
            SET
                is_read = TRUE,
                read_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND recipient_user_id = :recipient_user_id
              AND is_read = FALSE
              AND (
                  expires_at IS NULL
                  OR expires_at > CURRENT_TIMESTAMP
              )
            RETURNING
                {$this->selectColumns()}
            SQL
        );

        $statement->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->execute();

        $notification = $statement->fetch();

        if ($notification !== false) {
            return $this->mapNotification($notification);
        }

        // Reading an already-read notification remains idempotent.
        return $this->findForUser($notificationId, $userId);
    }

    public function markAllAsRead(int $userId): int
    {
        $statement = $this->connection->prepare(
            <<<'SQL'
            UPDATE notifications
            SET
                is_read = TRUE,
                read_at = CURRENT_TIMESTAMP
            WHERE recipient_user_id = :recipient_user_id
              AND is_read = FALSE
              AND (
                  expires_at IS NULL
                  OR expires_at > CURRENT_TIMESTAMP
              )
            SQL
        );

        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->execute();

        return $statement->rowCount();
    }

    public function deleteForUser(
        int $notificationId,
        int $userId
    ): bool {
        $statement = $this->connection->prepare(
            <<<'SQL'
            DELETE FROM notifications
            WHERE id = :id
              AND recipient_user_id = :recipient_user_id
            SQL
        );

        $statement->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $statement->bindValue(
            ':recipient_user_id',
            $userId,
            PDO::PARAM_INT
        );
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    private function selectColumns(): string
    {
        return <<<'SQL'
        id,
        recipient_user_id,
        type,
        title,
        message,
        related_entity_id,
        related_entity_type,
        action_url,
        metadata,
        is_read,
        created_at,
        read_at,
        expires_at
        SQL;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function mapNotification(array $row): array
    {
        $metadata = null;

        if ($row['metadata'] !== null) {
            try {
                $metadata = json_decode(
                    (string) $row['metadata'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (JsonException) {
                $metadata = null;
            }
        }

        return [
            'id' => (int) $row['id'],
            'recipient_user_id' => (int) $row['recipient_user_id'],
            'type' => (string) $row['type'],
            'title' => (string) $row['title'],
            'message' => (string) $row['message'],
            'related_entity_id' => $row['related_entity_id'] === null
                ? null
                : (int) $row['related_entity_id'],
            'related_entity_type' => $row['related_entity_type'] === null
                ? null
                : (string) $row['related_entity_type'],
            'action_url' => $row['action_url'] === null
                ? null
                : (string) $row['action_url'],
            'metadata' => $metadata,
            'is_read' => filter_var(
                $row['is_read'],
                FILTER_VALIDATE_BOOLEAN
            ),
            'created_at' => (string) $row['created_at'],
            'read_at' => $row['read_at'] === null
                ? null
                : (string) $row['read_at'],
            'expires_at' => $row['expires_at'] === null
                ? null
                : (string) $row['expires_at'],
        ];
    }

    private function bindNullableInteger(
        \PDOStatement $statement,
        string $parameter,
        ?int $value
    ): void {
        $statement->bindValue(
            $parameter,
            $value,
            $value === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
    }

    private function bindNullableString(
        \PDOStatement $statement,
        string $parameter,
        ?string $value
    ): void {
        $statement->bindValue(
            $parameter,
            $value,
            $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
    }
}