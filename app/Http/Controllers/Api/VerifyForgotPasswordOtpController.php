<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\AuthException;
use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyForgotPasswordOtpRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;

class VerifyForgotPasswordOtpController extends Controller
{
    public function __construct(private readonly ForgotPasswordService $service) {}

    /**
     * POST /api/v1/verify-forgot-password-otp
     */
    /**
     * @group Authentication
     * @unauthenticated
     *
     * Verify forgot password OTP
     *
     * Verifies the OTP sent via forgot-password. Returns a short-lived reset token to be used in reset-password.
     *
     * @bodyParam email string required The account email address. Example: john@example.com
     * @bodyParam otp string required The 6-digit OTP received via email. Example: 193847
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "OTP verified. Use the reset token to set a new password.",
     *   "reset_token": "a1b2c3d4e5f6..."
     * }
     * @response 422 scenario="Invalid OTP" {
     *   "success": false,
     *   "message": "Invalid OTP. 2 attempt(s) remaining."
     * }
     * @response 429 scenario="OTP locked" {
     *   "success": false,
     *   "message": "Too many attempts. Please wait 5 minute(s)."
     * }
     */
    public function __invoke(VerifyForgotPasswordOtpRequest $request): JsonResponse
    {
        try {
            $resetToken = $this->service->verifyOtp(
                $request->input('email'),
                $request->input('otp'),
            );
        } catch (OtpException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        } catch (AuthException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success'     => true,
            'message'     => 'OTP verified. Use the reset token to set a new password.',
            'reset_token' => $resetToken,
        ]);
    }
}
