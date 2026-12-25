<?php

declare(strict_types=1);

namespace PopNote\Services;

use JsonException;
use PopNote\Repositories\NotificationRepository;
use PopNote\Repositories\UserRepository;
use PopNote\Validation\NotificationValidator;
use RuntimeException;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly UserRepository $users,
        private readonly NotificationValidator $validator
    ) {
    }

    public function create(array $input): array
    {
        $validated = $this->validator->validateCreate($input);

        $recipient = $this->users->findById(
            $validated['recipient_user_id']
        );

        if (
            $recipient === null
            || $recipient['is_active'] !== true
        ) {
            throw new RuntimeException(
                'Notification recipient was not found.',
                404
            );
        }

        $metadataJson = null;

        if ($validated['metadata'] !== null) {
            try {
                $metadataJson = json_encode(
                    $validated['metadata'],
                    JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                    | JSON_THROW_ON_ERROR
                );
            } catch (JsonException $exception) {
                throw new RuntimeException(
                    'Notification metadata contains invalid data.',
                    422,
                    $exception
                );
            }
        }

        return $this->notifications->create(
            $validated['recipient_user_id'],
            $validated['type'],
            $validated['title'],
            $validated['message'],
            $validated['related_entity_id'],
            $validated['related_entity_type'],
            $validated['action_url'],
            $metadataJson,
            $validated['expires_at']
        );
    }

    public function listForUser(
        int $userId,
        array $query,
        int $defaultLimit,
        int $maximumLimit
    ): array {
        $pagination = $this->validator->validateListQuery(
            $query,
            $defaultLimit,
            $maximumLimit
        );

        $items = $this->notifications->listForUser(
            $userId,
            $pagination['unread_only'],
            $pagination['limit'],
            $pagination['offset']
        );

        $totalItems = $this->notifications->countForUser(
            $userId,
            $pagination['unread_only']
        );

        $totalPages = $totalItems === 0
            ? 0
            : (int) ceil(
                $totalItems / $pagination['limit']
            );

        return [
            'items' => $items,
            'pagination' => [
                'page' => $pagination['page'],
                'limit' => $pagination['limit'],
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function unreadCount(int $userId): array
    {
        return [
            'count' => $this->notifications->countForUser(
                $userId,
                true
            ),
        ];
    }

    public function markAsRead(
        int $notificationId,
        int $userId
    ): array {
        $notification = $this->notifications->markAsRead(
            $notificationId,
            $userId
        );

        if ($notification === null) {
            throw new RuntimeException(
                'Notification was not found.',
                404
            );
        }

        return $notification;
    }

    public function markAllAsRead(int $userId): array
    {
        return [
            'marked_read' => $this->notifications->markAllAsRead(
                $userId
            ),
        ];
    }

    public function delete(
        int $notificationId,
        int $userId
    ): void {
        $deleted = $this->notifications->deleteForUser(
            $notificationId,
            $userId
        );

        if (!$deleted) {
            throw new RuntimeException(
                'Notification was not found.',
                404
            );
        }
    }
}