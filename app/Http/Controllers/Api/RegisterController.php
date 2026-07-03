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
     * POST /api/v1/register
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
