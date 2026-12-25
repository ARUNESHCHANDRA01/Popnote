<?php

declare(strict_types=1);

namespace PopNote\Validation;

final class AuthValidator
{
    public function __construct(
        private readonly int $passwordMinimumLength
    ) {
    }

    /**
     * @return array{
     *     email: string,
     *     password: string,
     *     full_name: string
     * }
     */
    public function validateRegistration(array $input): array
    {
        $errors = [];

        $this->rejectUnexpectedFields(
            $input,
            ['email', 'password', 'full_name'],
            $errors
        );

        $email = $this->readString($input, 'email', $errors);
        $password = $this->readString(
            $input,
            'password',
            $errors,
            false
        );
        $fullName = $this->readString($input, 'full_name', $errors);

        if ($email !== null) {
            $email = strtolower($email);

            if (
                strlen($email) > 320
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            ) {
                $errors[] = [
                    'field' => 'email',
                    'code' => 'INVALID_FORMAT',
                    'message' => 'Enter a valid email address.',
                ];
            }
        }

        if ($password !== null) {
            $passwordLength = strlen($password);

            if ($passwordLength < $this->passwordMinimumLength) {
                $errors[] = [
                    'field' => 'password',
                    'code' => 'TOO_SHORT',
                    'message' => sprintf(
                        'Password must be at least %d characters.',
                        $this->passwordMinimumLength
                    ),
                ];
            }

            if ($passwordLength > 128) {
                $errors[] = [
                    'field' => 'password',
                    'code' => 'TOO_LONG',
                    'message' => 'Password must not exceed 128 characters.',
                ];
            }
        }

        if ($fullName !== null) {
            if (strlen($fullName) > 120) {
                $errors[] = [
                    'field' => 'full_name',
                    'code' => 'TOO_LONG',
                    'message' => 'Full name must not exceed 120 characters.',
                ];
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $fullName) === 1) {
                $errors[] = [
                    'field' => 'full_name',
                    'code' => 'INVALID_CHARACTERS',
                    'message' => 'Full name contains invalid characters.',
                ];
            }
        }

        $this->throwIfInvalid($errors);

        return [
            'email' => $email,
            'password' => $password,
            'full_name' => $fullName,
        ];
    }

    /**
     * @return array{
     *     email: string,
     *     password: string
     * }
     */
    public function validateLogin(array $input): array
    {
        $errors = [];

        $this->rejectUnexpectedFields(
            $input,
            ['email', 'password'],
            $errors
        );

        $email = $this->readString($input, 'email', $errors);
        $password = $this->readString(
            $input,
            'password',
            $errors,
            false
        );

        if ($email !== null) {
            $email = strtolower($email);

            if (
                strlen($email) > 320
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            ) {
                $errors[] = [
                    'field' => 'email',
                    'code' => 'INVALID_FORMAT',
                    'message' => 'Enter a valid email address.',
                ];
            }
        }

        $this->throwIfInvalid($errors);

        return [
            'email' => $email,
            'password' => $password,
        ];
    }

    /**
     * @return array{
     *     current_password: string,
     *     new_password: string
     * }
     */
    public function validatePasswordChange(array $input): array
    {
        $errors = [];

        $this->rejectUnexpectedFields(
            $input,
            ['current_password', 'new_password'],
            $errors
        );

        $currentPassword = $this->readString(
            $input,
            'current_password',
            $errors,
            false
        );

        $newPassword = $this->readString(
            $input,
            'new_password',
            $errors,
            false
        );

        if ($newPassword !== null) {
            $passwordLength = strlen($newPassword);

            if ($passwordLength < $this->passwordMinimumLength) {
                $errors[] = [
                    'field' => 'new_password',
                    'code' => 'TOO_SHORT',
                    'message' => sprintf(
                        'New password must be at least %d characters.',
                        $this->passwordMinimumLength
                    ),
                ];
            }

            if ($passwordLength > 128) {
                $errors[] = [
                    'field' => 'new_password',
                    'code' => 'TOO_LONG',
                    'message' => 'New password must not exceed 128 characters.',
                ];
            }
        }

        if (
            $currentPassword !== null
            && $newPassword !== null
            && hash_equals($currentPassword, $newPassword)
        ) {
            $errors[] = [
                'field' => 'new_password',
                'code' => 'MUST_DIFFER',
                'message' => 'New password must differ from the current password.',
            ];
        }

        $this->throwIfInvalid($errors);

        return [
            'current_password' => $currentPassword,
            'new_password' => $newPassword,
        ];
    }

    private function readString(
        array $input,
        string $field,
        array &$errors,
        bool $trim = true
    ): ?string {
        if (
            !array_key_exists($field, $input)
            || !is_string($input[$field])
        ) {
            $errors[] = [
                'field' => $field,
                'code' => 'REQUIRED',
                'message' => sprintf('%s is required.', $field),
            ];

            return null;
        }

        $value = $trim
            ? trim($input[$field])
            : $input[$field];

        if ($value === '') {
            $errors[] = [
                'field' => $field,
                'code' => 'REQUIRED',
                'message' => sprintf('%s is required.', $field),
            ];

            return null;
        }

        return $value;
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