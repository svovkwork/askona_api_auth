<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Middleware\Pipeline;
use App\Routing\Router;
use Psr\Container\ContainerInterface;

/**
 * HTTP-ядро: прогоняет запрос через глобальные middleware,
 * находит маршрут, затем — через middleware маршрута к контроллеру.
 */
final class Kernel
{
    /** @param list<string> $middleware */
    public function __construct(
        private readonly Router $router,
        private readonly Pipeline $pipeline,
        private readonly ContainerInterface $container,
        private readonly array $middleware,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        return $this->pipeline->process($request, $this->middleware, $this->dispatch(...));
    }

    private function dispatch(Request $request): JsonResponse
    {
        [$route, $params] = $this->router->match($request->method(), $request->path());

        foreach ($params as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        [$controller, $action] = $route->handler;

        return $this->pipeline->process(
            $request,
            $route->getMiddleware(),
            fn (Request $request): JsonResponse => $this->container->get($controller)->$action($request),
        );
    }
}
