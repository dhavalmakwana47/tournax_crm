<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Player\StorePushSubscriptionDTO;
use App\Http\Requests\Player\DeletePushSubscriptionRequest;
use App\Http\Requests\Player\StorePushSubscriptionRequest;
use App\Services\Player\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerPushSubscriptionController extends Controller
{
    public function __construct(
        private readonly WebPushService $webPushService,
    ) {}

    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $dto = StorePushSubscriptionDTO::fromArray(
            $request->validated(),
            $request->userAgent(),
        );

        $subscription = $this->webPushService->subscribe((int) $request->user()->id, $dto);

        return response()->json([
            'subscribed'     => true,
            'subscriptionId' => $subscription->id,
        ], 201);
    }

    public function destroy(DeletePushSubscriptionRequest $request): JsonResponse
    {
        $removed = $this->webPushService->unsubscribe(
            (int) $request->user()->id,
            (string) $request->validated('endpoint'),
        );

        return response()->json([
            'removed' => $removed > 0,
        ]);
    }

    public function test(Request $request): JsonResponse
    {
        $result = $this->webPushService->sendToUser((int) $request->user()->id, [
            'id'        => 'test-'.time(),
            'title'     => 'TournaX Background Push Active',
            'message'   => 'This alert came through your browser Service Worker and works even when tabs are closed.',
            'actionUrl' => '/player/notifications',
            'type'      => 'tournament_update',
        ]);

        return response()->json($result);
    }
}

