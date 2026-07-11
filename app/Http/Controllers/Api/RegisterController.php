<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\RegisterDTO;
use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\RegisterResource;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    public function __construct(private readonly RegistrationService $registrationService) {}

    /**
     * @group Authentication
     * @unauthenticated
     *
     * Register a new user
     *
     * Creates a new user account and sends an OTP to the provided email for verification.
     *
     * @response 201 scenario="Success" {
     *   "success": true,
     *   "message": "Registration successful. Please verify your email."
     * }
     * @response 422 scenario="Validation error" {
     *   "message": "The email has already been taken.",
     *   "errors": { "email": ["The email has already been taken."] }
     * }
     */
    public function __invoke(RegisterRequest $request): RegisterResource|JsonResponse
    {
        try {
            $dto  = RegisterDTO::fromRequest($request->validated());
            $user = $this->registrationService->register($dto);
        } catch (OtpException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        return new RegisterResource($user);
    }
}
