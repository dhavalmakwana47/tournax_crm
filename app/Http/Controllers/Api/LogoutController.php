<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * @group Authentication
     * @authenticated
     *
     * Logout
     *
     * Revokes the current Bearer token.
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Logged out successfully."
     * }
     */
    public function __invoke(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
