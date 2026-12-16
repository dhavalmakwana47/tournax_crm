<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Player\PlayerParticipationRequestService;
use App\Services\Player\PlayerScrimBookingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerRequestsController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly PlayerParticipationRequestService $requestService,
        private readonly PlayerScrimBookingService $scrimBookingService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $userId = (int) $request->user()->id;

        $type = strtolower(trim((string) $request->query('type', 'tournaments')));
        if (! in_array($type, ['tournaments', 'scrims'], true)) {
            $type = 'tournaments';
        }

        $status = strtolower(trim((string) $request->query('status', 'pending')));
        $search = trim((string) $request->query('q', $request->query('ref', '')));
        $page = max(1, (int) $request->query('page', 1));

        $allowed = $type === 'scrims'
            ? ['all', 'pending', 'confirmed', 'waitlisted', 'rejected', 'cancelled']
            : ['all', 'pending', 'approved', 'rejected'];
        if (! in_array($status, $allowed, true)) {
            $status = 'pending';
        }

        if ($type === 'scrims') {
            $scrimTracker = $this->scrimBookingService->buildTracker($userId, $status, $search, $page, self::PER_PAGE);
            $tracker = [
                'counts' => $this->requestService->countStatusesForUser($userId),
                'requests' => [],
                'pagination' => $this->emptyPagination(),
            ];
        } else {
            $tracker = $this->requestService->buildTracker($userId, $status, $search, $page, self::PER_PAGE);
            $scrimTracker = [
                'counts' => $this->scrimBookingService->countStatusesForUser($userId),
                'bookings' => [],
                'pagination' => $this->emptyPagination(),
            ];
        }

        return Inertia::render('Player/Requests', [
            'type' => $type,
            'tracker' => $tracker,
            'scrimTracker' => $scrimTracker,
            'filters' => [
                'status' => $status,
                'q' => $search,
                'page' => $page,
            ],
            'initialStatus' => $status,
            'initialSearch' => $search,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPagination(): array
    {
        return [
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => self::PER_PAGE,
            'total' => 0,
            'from' => null,
            'to' => null,
        ];
    }
}
