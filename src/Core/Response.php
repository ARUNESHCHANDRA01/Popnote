<?php

declare(strict_types=1);

namespace PopNote\Core;

use JsonException;

final class Response
{
    public static function envelope(
        bool $success,
        string $message,
        mixed $data = null,
        array $errors = []
    ): array {
        return [
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
        ];
    }

    public static function send(
        bool $success,
        string $message,
        mixed $data = null,
        array $errors = [],
        int $statusCode = 200
    ): void {
        http_response_code($statusCode);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        try {
            echo json_encode(
                self::envelope($success, $message, $data, $errors),
                JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
                | JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            http_response_code(500);

            echo '{"success":false,"message":"Response encoding failed","data":null,"errors":[]}';
        }
    }

    public static function success(
        string $message,
        mixed $data = null,
        int $statusCode = 200
    ): void {
        self::send(true, $message, $data, [], $statusCode);
    }

    public static function error(
        string $message,
        int $statusCode,
        array $errors = []
    ): void {
        self::send(false, $message, null, $errors, $statusCode);
    }
}