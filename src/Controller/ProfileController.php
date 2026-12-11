<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Http\JsonResponse;
use App\Http\Request;
use App\Service\ProfileService;
use App\Security\FormGuard;
use App\Validation\ChangePasswordValidator;
use App\Validation\UpdateProfileValidator;

final class ProfileController
{
    public function __construct(
        private readonly ProfileService $profile,
        private readonly FormGuard $formGuard,
        private readonly UpdateProfileValidator $updateValidator,
        private readonly ChangePasswordValidator $passwordValidator,
    ) {
    }

    /** GET /api/me */
    public function show(Request $request): JsonResponse
    {
        return JsonResponse::data($this->user($request)->toArray());
    }

    /** PATCH /api/me */
    public function update(Request $request): JsonResponse
    {
        $data = $this->updateValidator->validate($request->body());

        $user = $this->profile->updateProfile(
            $this->user($request),
            $data['name'],
            $data['email'],
            $data['current_password'],
        );

        return new JsonResponse([
            'data' => $user->toArray(),
            'next_token' => $this->formGuard->issueForClient('profile'),
        ]);
    }

    /** PATCH /api/me/password */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $this->passwordValidator->validate($request->body());

        $this->profile->changePassword($this->user($request), $data['current_password'], $data['new_password']);

        return JsonResponse::noContent();
    }

    /** Пользователь, которого положил AuthMiddleware. */
    private function user(Request $request): User
    {
        return $request->attribute('user');
    }
}
