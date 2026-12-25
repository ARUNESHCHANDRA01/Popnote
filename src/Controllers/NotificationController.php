<?php

declare(strict_types=1);

namespace PopNote\Controllers;

use InvalidArgumentException;
use PopNote\Core\Request;
use PopNote\Services\NotificationService;
use RuntimeException;

final class NotificationController
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly int $defaultLimit,
        private readonly int $maximumLimit
    ) {
    }

    public function list(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);

        return $this->notificationService->listForUser(
            $userId,
            $request->queryParameters(),
            $this->defaultLimit,
            $this->maximumLimit
        );
    }

    public function unreadCount(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);

        return $this->notificationService->unreadCount($userId);
    }

    public function markAsRead(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);
        $notificationId = $this->notificationId($parameters);

        return $this->notificationService->markAsRead(
            $notificationId,
            $userId
        );
    }

    public function markAllAsRead(
        Request $request,
        array $parameters
    ): array {
        $userId = $this->authenticatedUserId($request);

        return $this->notificationService->markAllAsRead($userId);
    }

    public function delete(
        Request $request,
        array $parameters
    ): ?array {
        $userId = $this->authenticatedUserId($request);
        $notificationId = $this->notificationId($parameters);

        $this->notificationService->delete(
            $notificationId,
            $userId
        );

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

    private function notificationId(array $parameters): int
    {
        $value = $parameters['notificationId'] ?? null;

        if (
            !is_string($value)
            || preg_match('/^\d+$/', $value) !== 1
            || (int) $value < 1
        ) {
            throw new InvalidArgumentException(
                'Notification ID must be a positive integer.'
            );
        }

        return (int) $value;
    }
}