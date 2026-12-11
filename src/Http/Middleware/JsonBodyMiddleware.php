<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;

/**
 * Разбирает JSON-тело запроса. Принимает только application/json:
 * обычная HTML-форма с чужого сайта такой запрос отправить не может.
 */
final class JsonBodyMiddleware implements Middleware
{
    private const MAX_BYTES = 64 * 1024;

    public function handle(Request $request, callable $next, string ...$params): JsonResponse
    {
        $raw = $request->rawBody();
        if ($request->isSafeMethod() || $raw === '') {
            return $next($request);
        }

        if (strlen($raw) > self::MAX_BYTES) {
            throw HttpException::payloadTooLarge();
        }

        $contentType = strtolower(trim(explode(';', $request->header('Content-Type') ?? '')[0]));
        if ($contentType !== 'application/json') {
            throw HttpException::unsupportedMediaType();
        }

        try {
            $data = json_decode($raw, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw HttpException::badRequest('Некорректный JSON');
        }

        if (!$data instanceof \stdClass) {
            throw HttpException::badRequest('Ожидается JSON-объект');
        }

        return $next($request->withBody(get_object_vars($data)));
    }
}
