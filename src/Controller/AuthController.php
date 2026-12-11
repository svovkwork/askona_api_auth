<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Http\Request;
use App\Service\AuthService;
use App\Validation\LoginValidator;
use App\Validation\RegisterValidator;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly RegisterValidator $registerValidator,
        private readonly LoginValidator $loginValidator,
    ) {
    }

    /** POST /api/register */
    public function register(Request $request): JsonResponse
    {
        $data = $this->registerValidator->validate($request->body());
        $user = $this->auth->register($data['email'], $data['name'], $data['password']);

        return JsonResponse::data($user->toArray(), 201);
    }

    /** POST /api/login */
    public function login(Request $request): JsonResponse
    {
        $data = $this->loginValidator->validate($request->body());
        $user = $this->auth->login($data['email'], $data['password']);

        return JsonResponse::data($user->toArray());
    }

    /** POST /api/logout */
    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout();

        return JsonResponse::noContent();
    }
}
