<?php

declare(strict_types=1);

use PopNote\Controllers\AuthController;
use PopNote\Controllers\NotificationController;
use PopNote\Controllers\UserController;
use PopNote\Core\Request;
use PopNote\Core\Response;
use PopNote\Core\Router;
use PopNote\Middleware\AuthMiddleware;
use PopNote\Middleware\CorsMiddleware;
use PopNote\Repositories\AccessTokenRepository;
use PopNote\Repositories\NotificationRepository;
use PopNote\Repositories\UserRepository;
use PopNote\Services\AuthService;
use PopNote\Services\NotificationService;
use PopNote\Support\TokenGenerator;
use PopNote\Validation\AuthValidator;
use PopNote\Validation\NotificationValidator;
use PopNote\Validation\UserValidator;
use PopNote\Validation\ValidationException;

try {
    $container = require dirname(__DIR__) . '/bootstrap/app.php';

    $config = $container['config'];
    $pdo = $container['db'];

    $tokenGenerator = new TokenGenerator();

    $userRepository = new UserRepository($pdo);
    $accessTokenRepository = new AccessTokenRepository($pdo);
    $notificationRepository = new NotificationRepository($pdo);

    $authValidator = new AuthValidator(
        $config['auth']['password_min_length']
    );

    $userValidator = new UserValidator();
    $notificationValidator = new NotificationValidator();

    $authService = new AuthService(
        $pdo,
        $userRepository,
        $accessTokenRepository,
        $tokenGenerator,
        $config['auth']['access_token_ttl_seconds']
    );

    $notificationService = new NotificationService(
        $notificationRepository,
        $userRepository,
        $notificationValidator
    );

    $authController = new AuthController(
        $authService,
        $authValidator
    );

    $userController = new UserController(
        $userRepository,
        $userValidator
    );

    $notificationController = new NotificationController(
        $notificationService,
        $config['notifications']['pagination_default_limit'],
        $config['notifications']['pagination_max_limit']
    );

    $authMiddleware = new AuthMiddleware(
        $accessTokenRepository,
        $tokenGenerator
    );

    $request = Request::fromGlobals(
        $config['notifications']['request_max_body_bytes']
    );

    $corsMiddleware = new CorsMiddleware(
        $config['cors']['allowed_origins']
    );

    if (!$corsMiddleware->apply($request)) {
        return;
    }

    $router = new Router();

    $router->get(
        '/api/v1/health',
        static function (Request $request, array $parameters) use ($pdo): array {
            $pdo->query('SELECT 1');

            return [
                'service' => 'PopNote',
                'status' => 'ok',
                'database' => 'connected',
            ];
        }
    );

    $router->post(
        '/api/v1/auth/register',
        [$authController, 'register']
    );

    $router->post(
        '/api/v1/auth/login',
        [$authController, 'login']
    );

    $protected = static function (
        callable $handler
    ) use ($authMiddleware): callable {
        return static function (
            Request $request,
            array $parameters
        ) use ($authMiddleware, $handler): mixed {
            $authMiddleware->authenticate($request);

            return $handler($request, $parameters);
        };
    };

    $router->post(
        '/api/v1/auth/logout',
        $protected([$authController, 'logout'])
    );

    $router->get(
        '/api/v1/me',
        $protected([$userController, 'me'])
    );

    $router->patch(
        '/api/v1/me',
        $protected([$userController, 'updateProfile'])
    );

    $router->post(
        '/api/v1/me/password',
        $protected([$authController, 'changePassword'])
    );

    $router->post(
        '/api/v1/me/deactivate',
        $protected([$authController, 'deactivate'])
    );

    $router->get(
        '/api/v1/notifications',
        $protected([$notificationController, 'list'])
    );

    $router->get(
        '/api/v1/notifications/unread-count',
        $protected([$notificationController, 'unreadCount'])
    );

    $router->patch(
        '/api/v1/notifications/{notificationId}/read',
        $protected([$notificationController, 'markAsRead'])
    );

    $router->post(
        '/api/v1/notifications/read-all',
        $protected([$notificationController, 'markAllAsRead'])
    );

    $router->delete(
        '/api/v1/notifications/{notificationId}',
        $protected([$notificationController, 'delete'])
    );

    $data = $router->dispatch($request);

    $statusCode = $request->path() === '/api/v1/auth/register'
        ? 201
        : 200;

    Response::success(
        'Request completed successfully.',
        $data,
        $statusCode
    );
} catch (ValidationException $exception) {
    Response::error(
        $exception->getMessage(),
        422,
        $exception->errors()
    );
} catch (\Throwable $exception) {
    $statusCode = 500;
    $message = 'An unexpected server error occurred.';

    if ($exception instanceof \InvalidArgumentException) {
        $statusCode = 400;
        $message = $exception->getMessage();
    } elseif (
        in_array($exception->getCode(), [401, 403, 404, 405, 409], true)
    ) {
        $statusCode = $exception->getCode();
        $message = $exception->getMessage();
    }

    Response::error($message, $statusCode);
}