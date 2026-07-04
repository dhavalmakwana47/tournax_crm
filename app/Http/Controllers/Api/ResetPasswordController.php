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
