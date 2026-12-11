<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Exception\HttpException;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Security\CsrfTokenManager;
use App\Security\FormGuard;

final class SecurityController
{
    public function __construct(
        private readonly CsrfTokenManager $csrf,
        private readonly FormGuard $formGuard,
    ) {
    }

    /** GET /api/csrf */
    public function csrf(Request $request): JsonResponse
    {
        return JsonResponse::data(['csrf_token' => $this->csrf->token()]);
    }

    /** GET /api/forms/{form}/token */
    public function formToken(Request $request): JsonResponse
    {
        $form = (string) $request->attribute('form');

        if (!$this->formGuard->supports($form)) {
            throw HttpException::notFound('Неизвестная форма');
        }

        return JsonResponse::data([
            'csrf_token' => $this->csrf->token(),
        ] + $this->formGuard->issueForClient($form));
    }
}
