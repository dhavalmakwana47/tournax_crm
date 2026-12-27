<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\ContactSubmissionDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitContactRequest;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;

class SupportContactController extends Controller
{
    public function __construct(
        private readonly ContactService $service,
    ) {}

    public function __invoke(SubmitContactRequest $request): JsonResponse
    {
        $dto = ContactSubmissionDTO::fromRequest($request->validated());
        $this->service->create($dto);

        return response()->json([
            'success' => true,
            'message' => 'Your message has been sent successfully. We will get back to you shortly.',
        ], 201);
    }
}
