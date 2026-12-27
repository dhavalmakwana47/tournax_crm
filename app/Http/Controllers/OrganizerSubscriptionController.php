<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\InitiateSubscriptionDTO;
use App\DTOs\VerifyPaymentDTO;
use App\Exceptions\SubscriptionPlanException;
use App\Http\Requests\Organizer\InitiateSubscriptionRequest;
use App\Http\Requests\Organizer\VerifyPaymentRequest;
use App\Http\Resources\SubscriptionPlanResource;
use App\Http\Resources\UserSubscriptionResource;
use App\Services\OrganizerSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerSubscriptionController extends Controller
{
    public function __construct(
        private readonly OrganizerSubscriptionService $service,
    ) {}

    public function plans(): JsonResponse
    {
        $plans = $this->service->listPlans();

        return response()->json([
            'data' => SubscriptionPlanResource::collection($plans),
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $subscription = $this->service->currentSubscription((int) $request->user()->id);

        return response()->json([
            'data' => $subscription ? new UserSubscriptionResource($subscription) : null,
        ]);
    }

    public function initiate(InitiateSubscriptionRequest $request): JsonResponse
    {
        $dto    = InitiateSubscriptionDTO::fromRequest($request->validated());
        $result = $this->service->initiatePayment((int) $request->user()->id, $dto);

        return response()->json(['data' => $result]);
    }

    public function verify(VerifyPaymentRequest $request): JsonResponse
    {
        $dto          = VerifyPaymentDTO::fromRequest($request->validated());
        $subscription = $this->service->verifyAndActivate((int) $request->user()->id, $dto);

        return response()->json([
            'message' => 'Subscription activated successfully.',
            'data'    => new UserSubscriptionResource($subscription),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        try {
            $this->service->cancelActiveSubscription((int) $request->user()->id);
        } catch (SubscriptionPlanException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled. You have been moved to the Free plan.',
        ]);
    }
}
