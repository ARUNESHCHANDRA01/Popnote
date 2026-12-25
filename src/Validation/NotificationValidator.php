<?php

declare(strict_types=1);

namespace PopNote\Validation;

use DateTimeImmutable;
use DateTimeZone;

final class NotificationValidator
{
    /**
     * @return array{
     *     recipient_user_id: int,
     *     type: string,
     *     title: string,
     *     message: string,
     *     related_entity_id: int|null,
     *     related_entity_type: string|null,
     *     action_url: string|null,
     *     metadata: array<string, mixed>|null,
     *     expires_at: DateTimeImmutable|null
     * }
     */
    public function validateCreate(array $input): array
    {
        $errors = [];

        $allowedFields = [
            'recipient_user_id',
            'type',
            'title',
            'message',
            'related_entity_id',
            'related_entity_type',
            'action_url',
            'metadata',
            'expires_at',
        ];

        $this->rejectUnexpectedFields(
            $input,
            $allowedFields,
            $errors
        );

        $recipientUserId = $this->readPositiveInt(
            $input,
            'recipient_user_id',
            $errors,
            true
        );

        $type = $this->readString(
            $input,
            'type',
            $errors,
            true
        );

        $title = $this->readString(
            $input,
            'title',
            $errors,
            true
        );

        $message = $this->readString(
            $input,
            'message',
            $errors,
            true
        );

        $relatedEntityId = $this->readPositiveInt(
            $input,
            'related_entity_id',
            $errors,
            false
        );

        $relatedEntityType = $this->readString(
            $input,
            'related_entity_type',
            $errors,
            false
        );

        $actionUrl = $this->readString(
            $input,
            'action_url',
            $errors,
            false
        );

        $metadata = $input['metadata'] ?? null;

        if ($metadata !== null && !is_array($metadata)) {
            $errors[] = [
                'field' => 'metadata',
                'code' => 'INVALID_TYPE',
                'message' => 'metadata must be an object or null.',
            ];

            $metadata = null;
        }

        $expiresAt = $this->readExpiry(
            $input,
            $errors
        );

        if ($type !== null) {
            if (
                strlen($type) > 100
                || preg_match(
                    '/^[A-Za-z][A-Za-z0-9_.:-]{0,99}$/',
                    $type
                ) !== 1
            ) {
                $errors[] = [
                    'field' => 'type',
                    'code' => 'INVALID_FORMAT',
                    'message' => 'Notification type has an invalid format.',
                ];
            }
        }

        if ($title !== null && strlen($title) > 255) {
            $errors[] = [
                'field' => 'title',
                'code' => 'TOO_LONG',
                'message' => 'Title must not exceed 255 characters.',
            ];
        }

        if ($message !== null && strlen($message) > 10000) {
            $errors[] = [
                'field' => 'message',
                'code' => 'TOO_LONG',
                'message' => 'Message must not exceed 10000 characters.',
            ];
        }

        if (
            $relatedEntityId !== null
            && $relatedEntityType === null
        ) {
            $errors[] = [
                'field' => 'related_entity_type',
                'code' => 'REQUIRED_WITH_ENTITY_ID',
                'message' => 'related_entity_type is required when related_entity_id is provided.',
            ];
        }

        if (
            $relatedEntityId === null
            && $relatedEntityType !== null
        ) {
            $errors[] = [
                'field' => 'related_entity_id',
                'code' => 'REQUIRED_WITH_ENTITY_TYPE',
                'message' => 'related_entity_id is required when related_entity_type is provided.',
            ];
        }

        if (
            $relatedEntityType !== null
            && strlen($relatedEntityType) > 100
        ) {
            $errors[] = [
                'field' => 'related_entity_type',
                'code' => 'TOO_LONG',
                'message' => 'related_entity_type must not exceed 100 characters.',
            ];
        }

        if ($actionUrl !== null) {
            if (strlen($actionUrl) > 2048) {
                $errors[] = [
                    'field' => 'action_url',
                    'code' => 'TOO_LONG',
                    'message' => 'action_url must not exceed 2048 characters.',
                ];
            } elseif (!$this->isSafeActionUrl($actionUrl)) {
                $errors[] = [
                    'field' => 'action_url',
                    'code' => 'INVALID_URL',
                    'message' => 'action_url must be a relative path or an HTTP(S) URL.',
                ];
            }
        }

        $this->throwIfInvalid($errors);

        return [
            'recipient_user_id' => $recipientUserId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'related_entity_id' => $relatedEntityId,
            'related_entity_type' => $relatedEntityType,
            'action_url' => $actionUrl,
            'metadata' => $metadata,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * @return array{
     *     page: int,
     *     limit: int,
     *     offset: int,
     *     unread_only: bool
     * }
     */
    public function validateListQuery(
        array $query,
        int $defaultLimit,
        int $maximumLimit
    ): array {
        $errors = [];

        $allowedFields = [
            'page',
            'limit',
            'unread_only',
        ];

        $this->rejectUnexpectedFields(
            $query,
            $allowedFields,
            $errors
        );

        $page = $this->readQueryInt(
            $query,
            'page',
            1,
            1,
            1000000,
            $errors
        );

        $limit = $this->readQueryInt(
            $query,
            'limit',
            $defaultLimit,
            1,
            $maximumLimit,
            $errors
        );

        $unreadOnly = $this->readQueryBool(
            $query,
            'unread_only',
            false,
            $errors
        );

        $this->throwIfInvalid($errors);

        return [
            'page' => $page,
            'limit' => $limit,
            'offset' => ($page - 1) * $limit,
            'unread_only' => $unreadOnly,
        ];
    }

    private function readString(
        array $input,
        string $field,
        array &$errors,
        bool $required
    ): ?string {
        if (!array_key_exists($field, $input)) {
            if ($required) {
                $errors[] = [
                    'field' => $field,
                    'code' => 'REQUIRED',
                    'message' => sprintf('%s is required.', $field),
                ];
            }

            return null;
        }

        if (!is_string($input[$field])) {
            $errors[] = [
                'field' => $field,
                'code' => 'INVALID_TYPE',
                'message' => sprintf('%s must be a string.', $field),
            ];

            return null;
        }

        $value = trim($input[$field]);

        if ($value === '' && $required) {
            $errors[] = [
                'field' => $field,
                'code' => 'REQUIRED',
                'message' => sprintf('%s is required.', $field),
            ];

            return null;
        }

        return $value === '' ? null : $value;
    }

    private function readPositiveInt(
        array $input,
        string $field,
        array &$errors,
        bool $required
    ): ?int {
        if (!array_key_exists($field, $input)) {
            if ($required) {
                $errors[] = [
                    'field' => $field,
                    'code' => 'REQUIRED',
                    'message' => sprintf('%s is required.', $field),
                ];
            }

            return null;
        }

        $value = $input[$field];

        if (
            !is_int($value)
            && !(
                is_string($value)
                && preg_match('/^\d+$/', $value) === 1
            )
        ) {
            $errors[] = [
                'field' => $field,
                'code' => 'INVALID_TYPE',
                'message' => sprintf('%s must be a positive integer.', $field),
            ];

            return null;
        }

        $number = (int) $value;

        if ($number < 1) {
            $errors[] = [
                'field' => $field,
                'code' => 'INVALID_VALUE',
                'message' => sprintf('%s must be greater than zero.', $field),
            ];

            return null;
        }

        return $number;
    }

    private function readExpiry(
        array $input,
        array &$errors
    ): ?DateTimeImmutable {
        if (!array_key_exists('expires_at', $input)) {
            return null;
        }

        if (
            $input['expires_at'] === null
            || $input['expires_at'] === ''
        ) {
            return null;
        }

        if (!is_string($input['expires_at'])) {
            $errors[] = [
                'field' => 'expires_at',
                'code' => 'INVALID_TYPE',
                'message' => 'expires_at must be an ISO-8601 timestamp.',
            ];

            return null;
        }

        try {
            $expiresAt = new DateTimeImmutable(
                $input['expires_at'],
                new DateTimeZone('UTC')
            );
        } catch (\Exception) {
            $errors[] = [
                'field' => 'expires_at',
                'code' => 'INVALID_FORMAT',
                'message' => 'expires_at must be a valid ISO-8601 timestamp.',
            ];

            return null;
        }

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('UTC')
        );

        if ($expiresAt <= $now) {
            $errors[] = [
                'field' => 'expires_at',
                'code' => 'MUST_BE_FUTURE',
                'message' => 'expires_at must be in the future.',
            ];
        }

        return $expiresAt;
    }

    private function readQueryInt(
        array $query,
        string $field,
        int $default,
        int $minimum,
        int $maximum,
        array &$errors
    ): int {
        if (!array_key_exists($field, $query)) {
            return $default;
        }

        $value = $query[$field];

        if (
            !is_string($value)
            || preg_match('/^\d+$/', $value) !== 1
        ) {
            $errors[] = [
                'field' => $field,
                'code' => 'INVALID_FORMAT',
                'message' => sprintf('%s must be an integer.', $field),
            ];

            return $default;
        }

        $number = (int) $value;

        if ($number < $minimum || $number > $maximum) {
            $errors[] = [
                'field' => $field,
                'code' => 'OUT_OF_RANGE',
                'message' => sprintf(
                    '%s must be between %d and %d.',
                    $field,
                    $minimum,
                    $maximum
                ),
            ];

            return $default;
        }

        return $number;
    }

    private function readQueryBool(
        array $query,
        string $field,
        bool $default,
        array &$errors
    ): bool {
        if (!array_key_exists($field, $query)) {
            return $default;
        }

        $value = strtolower((string) $query[$field]);

        return match ($value) {
            'true', '1' => true,
            'false', '0' => false,
            default => $this->invalidQueryBool(
                $field,
                $errors,
                $default
            ),
        };
    }

    private function invalidQueryBool(
        string $field,
        array &$errors,
        bool $default
    ): bool {
        $errors[] = [
            'field' => $field,
            'code' => 'INVALID_BOOLEAN',
            'message' => sprintf(
                '%s must be true, false, 1, or 0.',
                $field
            ),
        ];

        return $default;
    }

    private function isSafeActionUrl(string $url): bool
    {
        if (
            str_starts_with($url, '/')
            && !str_starts_with($url, '//')
        ) {
            return true;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array(
                strtolower($parts['scheme']),
                ['http', 'https'],
                true
            );
    }

    private function rejectUnexpectedFields(
        array $input,
        array $allowedFields,
        array &$errors
    ): void {
        foreach (array_keys($input) as $field) {
            if (!in_array($field, $allowedFields, true)) {
                $errors[] = [
                    'field' => (string) $field,
                    'code' => 'UNEXPECTED_FIELD',
                    'message' => 'This field is not allowed.',
                ];
            }
        }
    }

    private function throwIfInvalid(array $errors): void
    {
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }
}