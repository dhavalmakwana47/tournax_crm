<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeleteAccountConfirmRequest;
use App\Services\DeleteAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteAccountController extends Controller
{
    public function __construct(private readonly DeleteAccountService $service) {}

    /**
     * @group Account
     *
     * Step 1 — Request account deletion OTP
     *
     * Sends a 6-digit OTP to the authenticated user's email to confirm account deletion.
     *
     * @response 200 {
     *   "success": true,
     *   "message": "A confirmation OTP has been sent to your email."
     * }
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $this->service->sendOtp($request->user());

        return response()->json([
            'success' => true,
            'message' => 'A confirmation OTP has been sent to your email.',
        ]);
    }

    /**
     * @group Account
     *
     * Step 2 — Confirm account deletion with OTP
     *
     * Permanently deletes the authenticated user's account after OTP verification.
     * All tokens are revoked immediately.
     *
     * @bodyParam otp string required The 6-digit OTP received via email. Example: 482910
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Your account has been permanently deleted."
     * }
     * @response 422 {
     *   "success": false,
     *   "message": "Invalid OTP. 2 attempt(s) remaining."
     * }
     * @response 429 {
     *   "success": false,
     *   "message": "Too many incorrect attempts. A new OTP will be available in 5 minute(s)."
     * }
     */
    public function confirm(DeleteAccountConfirmRequest $request): JsonResponse
    {
        try {
            $this->service->deleteConfirmed($request->user(), $request->input('otp'));
        } catch (OtpException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Your account has been permanently deleted.',
        ]);
    }
}
