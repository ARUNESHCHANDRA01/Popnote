<?php

declare(strict_types=1);

namespace PopNote\Validation;

final class UserValidator
{
    /**
     * @return array{
     *     full_name: string
     * }
     */
    public function validateProfileUpdate(array $input): array
    {
        $errors = [];

        foreach (array_keys($input) as $field) {
            if ($field !== 'full_name') {
                $errors[] = [
                    'field' => (string) $field,
                    'code' => 'UNEXPECTED_FIELD',
                    'message' => 'This field is not allowed.',
                ];
            }
        }

        if (
            !array_key_exists('full_name', $input)
            || !is_string($input['full_name'])
        ) {
            $errors[] = [
                'field' => 'full_name',
                'code' => 'REQUIRED',
                'message' => 'full_name is required.',
            ];
        }

        $fullName = isset($input['full_name'])
            && is_string($input['full_name'])
            ? trim($input['full_name'])
            : '';

        if ($fullName === '') {
            $errors[] = [
                'field' => 'full_name',
                'code' => 'REQUIRED',
                'message' => 'full_name is required.',
            ];
        }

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

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'full_name' => $fullName,
        ];
    }
}