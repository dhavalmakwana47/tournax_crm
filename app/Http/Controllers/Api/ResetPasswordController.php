<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\AuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;

class ResetPasswordController extends Controller
{
    public function __construct(private readonly ForgotPasswordService $service) {}

    /**
     * POST /api/v1/reset-password
     */
    /**
     * @group Authentication
     * @unauthenticated
     *
     * Reset password
     *
     * Sets a new password using the reset token obtained from verify-forgot-password-otp.
     *
     * @bodyParam reset_token string required The reset token from verify-forgot-password-otp. Example: a1b2c3d4e5f6...
     * @bodyParam password string required New password (min 8 chars). Example: NewSecret@123
     * @bodyParam password_confirmation string required Must match password. Example: NewSecret@123
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "Password reset successfully. Please log in with your new password."
     * }
     * @response 422 scenario="Invalid or expired token" {
     *   "success": false,
     *   "message": "Invalid or expired reset token."
     * }
     */
    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $this->service->resetPassword(
                $request->input('reset_token'),
                $request->input('password'),
            );
        } catch (AuthException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please log in with your new password.',
        ]);
    }
}
