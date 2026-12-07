<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\RoleEnum;
use App\Exceptions\AuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleMobileLoginRequest;
use App\Http\Resources\LoginResource;
use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Http\JsonResponse;

class GoogleLoginController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $googleAuthService,
    ) {}

    public function __invoke(GoogleMobileLoginRequest $request): LoginResource|JsonResponse
    {
        $data = $request->validated();
        $role = strtolower((string) ($data['role'] ?? 'player')) === 'organizer'
            ? RoleEnum::Organizer
            : RoleEnum::Player;

        try {
            $token = $this->googleAuthService->loginWithIdToken(
                idToken:    (string) $data['id_token'],
                role:       $role,
                deviceData: $data,
                ipAddress:  $request->ip() ?? '',
                userAgent:  $request->userAgent() ?? '',
            );

            /** @var User $user */
            $user = User::with(['roles', 'permissions'])
                ->findOrFail($token->accessToken->tokenable_id);

            return new LoginResource(['token' => $token, 'user' => $user]);
        } catch (AuthException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }
}

