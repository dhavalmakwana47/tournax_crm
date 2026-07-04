<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\AuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ForgotPasswordController extends Controller
{
    public function __construct(private readonly ForgotPasswordService $service) {}

    /**
     * POST /api/v1/forgot-password
     */
    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            $this->service->sendOtp($request->input('email'));
        } catch (AuthException) {
            Log::warning('ForgotPasswordController: Failed to send OTP', [
                'email' => $request->input('email'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'If an account with that email exists, an OTP has been sent.',
        ]);
    }
}
