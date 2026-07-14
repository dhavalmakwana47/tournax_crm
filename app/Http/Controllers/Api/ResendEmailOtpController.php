<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendEmailOtpRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;

class ResendEmailOtpController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * POST /api/v1/resend-email-otp
     */
    /**
     * @group Authentication
     * @unauthenticated
     *
     * Resend email OTP
     *
     * Resends a verification OTP to the given email. Subject to a 5-minute cooldown and a 3-resend-per-15-min window.
     *
     * @bodyParam email string required The email address to resend OTP to. Example: john@example.com
     *
     * @response 200 scenario="Success" {
     *   "success": true,
     *   "message": "A new OTP has been sent to your email address."
     * }
     * @response 404 scenario="Not found" {
     *   "success": false,
     *   "message": "No account found with this email address."
     * }
     * @response 409 scenario="Already verified" {
     *   "success": false,
     *   "message": "This email is already verified."
     * }
     * @response 429 scenario="Cooldown active" {
     *   "success": false,
     *   "message": "Please wait 4 minute(s) before requesting a new OTP."
     * }
     */
    public function __invoke(ResendEmailOtpRequest $request): JsonResponse
    {
        $user = User::where('email', $request->input('email'))->first();

        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'No account found with this email address.'], 404);
        }

        if ($user->isEmailVerified()) {
            return response()->json(['success' => false, 'message' => 'This email is already verified.'], 409);
        }

        try {
            $this->otpService->resend($user);
        } catch (OtpException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'A new OTP has been sent to your email address.',
        ]);
    }
}
