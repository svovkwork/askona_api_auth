<?php

declare(strict_types=1);

use App\Container;
use App\Controller\AuthController;
use App\Controller\ProfileController;
use App\Controller\SecurityController;
use App\Database\Database;
use App\Database\Migrator;
use App\Http\Kernel;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Middleware\FormGuardMiddleware;
use App\Http\Middleware\JsonBodyMiddleware;
use App\Http\Middleware\Pipeline;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Session;
use App\Repository\UserRepository;
use App\Routing\Router;
use App\Security\CsrfTokenManager;
use App\Security\FormGuard;
use App\Security\PasswordHasher;
use App\Security\RateLimiter;
use App\Service\AuthService;
use App\Service\ProfileService;
use App\Validation\ChangePasswordValidator;
use App\Validation\LoginValidator;
use App\Validation\RegisterValidator;
use App\Validation\UpdateProfileValidator;

return static function (array $config): Container {
    $c = new Container();

    // Инфраструктура
    $c->set(Database::class, static fn () => new Database(
        $config['db']['dsn'],
        $config['db']['user'],
        $config['db']['password'],
    ));
    $c->set(Migrator::class, static fn (Container $c) => new Migrator(
        $c->get(Database::class),
        dirname(__DIR__) . '/migrations',
    ));
    $c->set(Session::class, static fn () => new Session($config['session']));

    // HTTP-ядро
    $c->set(Router::class, static function (): Router {
        $router = new Router();
        (require __DIR__ . '/routes.php')($router);

        return $router;
    });
    $c->set(Pipeline::class, static fn (Container $c) => new Pipeline($c));
    $c->set(Kernel::class, static fn (Container $c) => new Kernel(
        $c->get(Router::class),
        $c->get(Pipeline::class),
        $c,
        // Глобальные middleware, порядок важен: первый — самый внешний.
        [
            SecurityHeadersMiddleware::class,
            ErrorHandlerMiddleware::class,
            JsonBodyMiddleware::class,
            CsrfMiddleware::class,
        ],
    ));

    // Middleware
    $c->set(SecurityHeadersMiddleware::class, static fn () => new SecurityHeadersMiddleware());
    $c->set(ErrorHandlerMiddleware::class, static fn () => new ErrorHandlerMiddleware($config['debug']));
    $c->set(JsonBodyMiddleware::class, static fn () => new JsonBodyMiddleware());
    $c->set(CsrfMiddleware::class, static fn (Container $c) => new CsrfMiddleware($c->get(CsrfTokenManager::class)));
    $c->set(AuthMiddleware::class, static fn (Container $c) => new AuthMiddleware($c->get(AuthService::class)));
    $c->set(FormGuardMiddleware::class, static fn (Container $c) => new FormGuardMiddleware(
        $c->get(FormGuard::class),
        $c->get(RateLimiter::class),
        $config['forms'],
    ));

    // Безопасность
    $c->set(PasswordHasher::class, static fn () => new PasswordHasher());
    $c->set(RateLimiter::class, static fn (Container $c) => new RateLimiter($c->get(Database::class)));
    $c->set(CsrfTokenManager::class, static fn (Container $c) => new CsrfTokenManager($c->get(Session::class)));
    $c->set(FormGuard::class, static fn (Container $c) => new FormGuard(
        $c->get(Session::class),
        array_keys($config['forms']),
        $config['form_token']['min_seconds'],
        $config['form_token']['max_seconds'],
    ));

    // Данные и бизнес-логика
    $c->set(UserRepository::class, static fn (Container $c) => new UserRepository($c->get(Database::class)));
    $c->set(AuthService::class, static fn (Container $c) => new AuthService(
        $c->get(UserRepository::class),
        $c->get(PasswordHasher::class),
        $c->get(Session::class),
        $c->get(RateLimiter::class),
        $config['login_throttle']['max_attempts'],
        $config['login_throttle']['decay_seconds'],
    ));
    $c->set(ProfileService::class, static fn (Container $c) => new ProfileService(
        $c->get(UserRepository::class),
        $c->get(PasswordHasher::class),
        $c->get(AuthService::class),
    ));

    // Валидаторы
    $c->set(RegisterValidator::class, static fn () => new RegisterValidator());
    $c->set(LoginValidator::class, static fn () => new LoginValidator());
    $c->set(UpdateProfileValidator::class, static fn () => new UpdateProfileValidator());
    $c->set(ChangePasswordValidator::class, static fn () => new ChangePasswordValidator());

    // Контроллеры
    $c->set(SecurityController::class, static fn (Container $c) => new SecurityController(
        $c->get(CsrfTokenManager::class),
        $c->get(FormGuard::class),
    ));
    $c->set(AuthController::class, static fn (Container $c) => new AuthController(
        $c->get(AuthService::class),
        $c->get(RegisterValidator::class),
        $c->get(LoginValidator::class),
    ));
    $c->set(ProfileController::class, static fn (Container $c) => new ProfileController(
        $c->get(ProfileService::class),
        $c->get(FormGuard::class),
        $c->get(UpdateProfileValidator::class),
        $c->get(ChangePasswordValidator::class),
    ));

    return $c;
};
