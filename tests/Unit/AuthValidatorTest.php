<?php

declare(strict_types=1);

namespace PopNote\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PopNote\Validation\AuthValidator;
use PopNote\Validation\ValidationException;

final class AuthValidatorTest extends TestCase
{
    public function testValidRegistrationIsNormalized(): void
    {
        $validator = new AuthValidator(12);

        $result = $validator->validateRegistration([
            'email' => '  USER@Example.COM ',
            'password' => 'a-secure-password',
            'full_name' => '  Example User  ',
        ]);

        self::assertSame('user@example.com', $result['email']);
        self::assertSame('a-secure-password', $result['password']);
        self::assertSame('Example User', $result['full_name']);
    }

    public function testInvalidRegistrationReturnsFieldErrors(): void
    {
        $validator = new AuthValidator(12);

        try {
            $validator->validateRegistration([
                'email' => 'not-an-email',
                'password' => 'short',
                'full_name' => '',
            ]);

            self::fail('Expected validation to fail.');
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            self::assertNotEmpty($errors);

            $fields = array_column($errors, 'field');

            self::assertContains('email', $fields);
            self::assertContains('password', $fields);
            self::assertContains('full_name', $fields);
        }
    }

    public function testLoginRequiresValidEmailAndPassword(): void
    {
        $validator = new AuthValidator(12);

        $this->expectException(ValidationException::class);

        $validator->validateLogin([
            'email' => 'invalid-email',
            'password' => '',
        ]);
    }

    public function testNewPasswordMustDifferFromCurrentPassword(): void
    {
        $validator = new AuthValidator(12);

        try {
            $validator->validatePasswordChange([
                'current_password' => 'same-password',
                'new_password' => 'same-password',
            ]);

            self::fail('Expected password validation to fail.');
        } catch (ValidationException $exception) {
            $fields = array_column(
                $exception->errors(),
                'field'
            );

            self::assertContains('new_password', $fields);
        }
    }
}