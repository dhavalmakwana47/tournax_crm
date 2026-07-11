<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\LoginDTO;
use App\Exceptions\AuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\LoginResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * @group Authentication
     * @unauthenticated
     *
     * Login
     *
     * Authenticate with email/username and password. Returns a Bearer token.
     *
     * @response 200 scenario="Success" {
     *   "data": {
     *     "token": "1|abc123...",
     *     "user": { "id": 1, "name": "John", "email": "john@example.com" }
     *   }
     * }
     * @response 401 scenario="Invalid credentials" {
     *   "success": false,
     *   "message": "Invalid credentials."
     * }
     */
    public function __invoke(LoginRequest $request): LoginResource|JsonResponse
    {
        try {
            $dto   = LoginDTO::fromRequest($request->validated());
            $token = $this->authService->login(
                dto:       $dto,
                ipAddress: $request->ip() ?? '',
                userAgent: $request->userAgent() ?? '',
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
