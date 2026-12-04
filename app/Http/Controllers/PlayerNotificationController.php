<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PlayerNotificationController extends Controller
{
    private const PER_PAGE = 10;

    private const LATEST_LIMIT = 10;

    public function __construct(
        private readonly PlayerNotificationService $notificationService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        return Inertia::render('Player/Notifications', [
            'inbox' => $this->notificationService->getPaginatedInbox((int) $request->user()->id, self::PER_PAGE),
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        return response()->json(
            $this->notificationService->getInboxSummary((int) $request->user()->id, self::LATEST_LIMIT),
        );
    }

    public function markRead(Request $request, int $notification): JsonResponse|RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $this->notificationService->markRead($userId, $notification);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'unreadCount' => $this->notificationService->countUnread($userId),
            ]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->notificationService->markAllRead((int) $request->user()->id);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'unreadCount' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
