<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Http\Resources\VerifyOtpResource;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VerifyEmailOtpController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * POST /api/v1/verify-email-otp
     */
    /**
     * @group Authentication
     * @unauthenticated
     *
     * Verify email OTP
     *
     * Verifies the OTP sent to the user's email after registration. Returns a Bearer token on success.
     *
     * @bodyParam email string required The registered email address. Example: john@example.com
     * @bodyParam otp string required The 6-digit OTP received via email. Example: 482910
     *
     * @response 200 scenario="Success" {
     *   "data": {
     *     "token": "2|xyz789...",
     *     "user": { "id": 1, "name": "John", "email": "john@example.com" }
     *   }
     * }
     * @response 404 scenario="Not found" {
     *   "success": false,
     *   "message": "No account found with this email address."
     * }
     * @response 409 scenario="Already verified" {
     *   "success": false,
     *   "message": "This email is already verified."
     * }
     * @response 422 scenario="Invalid or expired OTP" {
     *   "success": false,
     *   "message": "Invalid OTP. 2 attempt(s) remaining."
     * }
     */
    public function __invoke(VerifyEmailOtpRequest $request): VerifyOtpResource|JsonResponse
    {
        $user = User::where('email', $request->input('email'))->first();

        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'No account found with this email address.'], 404);
        }

        if ($user->isEmailVerified()) {
            return response()->json(['success' => false, 'message' => 'This email is already verified.'], 409);
        }

        try {
            $this->otpService->verify($user, $request->input('otp'));
        } catch (OtpException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        $token = DB::transaction(function () use ($user) {
            $user->update(['email_verified_at' => now()]);

            return $user->createToken('mobile');
        });

        $user->load(['roles', 'permissions']);

        return new VerifyOtpResource(['token' => $token, 'user' => $user]);
    }
}
