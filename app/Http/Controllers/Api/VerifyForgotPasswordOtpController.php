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
