<?php

declare(strict_types=1);

namespace PopNote\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PopNote\Core\Request;
use PopNote\Core\Router;
use RuntimeException;

final class RouterTest extends TestCase
{
    public function testDispatchesAStaticRoute(): void
    {
        $router = new Router();

        $router->get(
            '/api/v1/health',
            static function (
                Request $request,
                array $parameters
            ): array {
                return ['status' => 'ok'];
            }
        );

        $request = new Request(
            [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/api/v1/health',
            ]
        );

        self::assertSame(
            ['status' => 'ok'],
            $router->dispatch($request)
        );
    }

    public function testDispatchesRouteParameters(): void
    {
        $router = new Router();

        $router->get(
            '/api/v1/notifications/{notificationId}',
            static function (
                Request $request,
                array $parameters
            ): string {
                return $parameters['notificationId'];
            }
        );

        $request = new Request(
            [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/api/v1/notifications/42',
            ]
        );

        self::assertSame(
            '42',
            $router->dispatch($request)
        );
    }

    public function testThrows405ForUnsupportedMethod(): void
    {
        $router = new Router();

        $router->get(
            '/api/v1/health',
            static function (
                Request $request,
                array $parameters
            ): array {
                return [];
            }
        );

        $request = new Request(
            [
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI' => '/api/v1/health',
            ]
        );

        try {
            $router->dispatch($request);
            self::fail('Expected a method-not-allowed exception.');
        } catch (RuntimeException $exception) {
            self::assertSame(405, $exception->getCode());
        }
    }

    public function testThrows404ForUnknownRoute(): void
    {
        $router = new Router();

        $request = new Request(
            [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => '/api/v1/unknown',
            ]
        );

        try {
            $router->dispatch($request);
            self::fail('Expected a route-not-found exception.');
        } catch (RuntimeException $exception) {
            self::assertSame(404, $exception->getCode());
        }
    }
}