<?php

declare(strict_types=1);

namespace PopNote\Middleware;

use PopNote\Core\Request;
use PopNote\Core\Response;

final class CorsMiddleware
{
    /**
     * @param array<int, string> $allowedOrigins
     */
    public function __construct(
        private readonly array $allowedOrigins
    ) {
    }

    public function apply(Request $request): bool
    {
        $origin = $request->header('Origin');

        // Non-browser and same-origin requests do not need CORS headers.
        if ($origin === null || $origin === '') {
            return true;
        }

        if (!in_array($origin, $this->allowedOrigins, true)) {
            Response::error(
                'Origin is not allowed.',
                403
            );

            return false;
        }

        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
        header('Access-Control-Max-Age: 600');

        if ($request->method() === 'OPTIONS') {
            Response::success(
                'CORS preflight accepted.'
            );

            return false;
        }

        return true;
    }
}