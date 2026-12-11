<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\FormGuardMiddleware;
use App\Routing\Router;

return static function (Router $router): void {
    $router->get('/api/csrf', [SecurityController::class, 'csrf']);
    $router->get('/api/forms/{form}/token', [SecurityController::class, 'formToken']);

    $router->post('/api/register', [AuthController::class, 'register'])
        ->middleware(FormGuardMiddleware::class . ':register');

    $router->post('/api/login', [AuthController::class, 'login'])
        ->middleware(FormGuardMiddleware::class . ':login');

    $router->post('/api/logout', [AuthController::class, 'logout']);

    $router->get('/api/me', [ProfileController::class, 'show'])
        ->middleware(AuthMiddleware::class);

    $router->patch('/api/me', [ProfileController::class, 'update'])
        ->middleware(AuthMiddleware::class, FormGuardMiddleware::class . ':profile');

    $router->patch('/api/me/password', [ProfileController::class, 'changePassword'])
        ->middleware(AuthMiddleware::class, FormGuardMiddleware::class . ':password');
};
