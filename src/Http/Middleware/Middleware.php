<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\JsonResponse;
use App\Http\Request;

/**
 * Звено цепочки обработки запроса (Chain of Responsibility):
 * может ответить сам или передать запрос дальше через $next.
 */
interface Middleware
{
    /**
     * @param callable(Request): JsonResponse $next
     * @param string ...$params параметры из записи «Класс:параметр»
     */
    public function handle(Request $request, callable $next, string ...$params): JsonResponse;
}
