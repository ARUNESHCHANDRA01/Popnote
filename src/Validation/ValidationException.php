<?php

declare(strict_types=1);

namespace PopNote\Validation;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /**
     * @param array<int, array{
     *     field: string,
     *     code: string,
     *     message: string
     * }> $errors
     */
    public function __construct(
        private readonly array $errors,
        string $message = 'Validation failed.'
    ) {
        parent::__construct($message, 422);
    }

    /**
     * @return array<int, array{
     *     field: string,
     *     code: string,
     *     message: string
     * }>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}