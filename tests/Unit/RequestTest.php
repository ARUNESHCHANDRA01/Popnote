<?php

declare(strict_types=1);

namespace PopNote\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PopNote\Core\Request;

final class RequestTest extends TestCase
{
    public function testReadsMethodPathQueryAndBearerToken(): void
    {
        $request = new Request(
            [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/api/v1/me?page=2',
                'HTTP_AUTHORIZATION' => 'Bearer test-token',
            ],
            [
                'page' => '2',
            ]
        );

        self::assertSame('GET', $request->method());
        self::assertSame('/api/v1/me', $request->path());
        self::assertSame('2', $request->query('page'));
        self::assertSame('test-token', $request->bearerToken());
    }

    public function testDecodesJsonObject(): void
    {
        $request = new Request(
            [
                'CONTENT_TYPE' => 'application/json',
            ],
            [],
            '{"name":"PopNote"}'
        );

        self::assertSame(
            ['name' => 'PopNote'],
            $request->jsonBody()
        );
    }

    public function testRejectsInvalidJson(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $request = new Request(
            [
                'CONTENT_TYPE' => 'application/json',
            ],
            [],
            '{"name":'
        );

        $request->jsonBody();
    }

    public function testRejectsNonJsonContentType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $request = new Request(
            [
                'CONTENT_TYPE' => 'text/plain',
            ],
            [],
            'plain text'
        );

        $request->jsonBody();
    }

    public function testRejectsOversizedRequestBody(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Request(
            [],
            [],
            '12345',
            4
        );
    }
}