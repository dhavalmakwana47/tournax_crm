<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\ScrimException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Scrim\StoreScrimSeriesRequest;
use App\Http\Requests\Scrim\UpdateScrimSeriesRequest;
use App\Models\Game;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Services\Scrim\ScrimBookingService;
use App\Services\Scrim\ScrimSessionMatchService;
use App\Services\Scrim\ScrimSessionScheduler;
use App\Services\Scrim\ScrimSeriesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimSeriesService $seriesService,
        private readonly ScrimBookingService $bookingService,
        private readonly ScrimSessionMatchService $matchService,
        private readonly ScrimSessionScheduler $scheduler,
    ) {}

    public function meta(): JsonResponse
    {
        $games = Game::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'success' => true,
            'data' => [
                'games' => $games,
                'modes' => ['solo', 'duo', 'squad'],
                'days_of_week' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status', 'all');
        $paginator = $this->seriesService->listForOrganizer((int) $request->user()->id, is_string($status) ? $status : 'all');

        return response()->json([
            'success' => true,
            'data' => $paginator->getCollection()->map(fn ($s) => $this->seriesPayload($s))->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'status_counts' => $this->seriesService->statusCounts((int) $request->user()->id),
            ],
        ]);
    }

    public function store(StoreScrimSeriesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $slots = $data['slots'] ?? [];
        $activate = (bool) ($data['activate'] ?? false);
        unset($data['slots'], $data['activate']);

        try {
            $series = $this->seriesService->create((int) $request->user()->id, $data, $slots);
            if ($activate) {
                $series = $this->seriesService->activate($series);
            }
        } catch (PlanQuotaException|ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->seriesPayload($series)], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $series = $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);
        $date = $request->input('date', now()->toDateString());

        $sessions = ScrimSession::with(['slotTemplate', 'bookings.team', 'matches.teams', 'standings.team'])
            ->where('scrim_series_id', $series->id)
            ->when($date, fn ($q) => $q->whereDate('session_date', $date))
            ->orderBy('starts_at')
            ->get();

        $sessionDates = ScrimSession::query()
            ->where('scrim_series_id', $series->id)
            ->whereDate('session_date', '>=', now()->subDays(7)->toDateString())
            ->orderBy('session_date')
            ->pluck('session_date')
            ->map(static fn ($d) => $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : (string) $d)
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'series' => $this->seriesPayload($series),
                'date' => $date,
                'session_dates' => $sessionDates,
                'sessions' => $sessions->map(fn ($s) => $this->sessionPayload($s))->values(),
            ],
        ]);
    }

    public function update(UpdateScrimSeriesRequest $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $series = $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);
        $data = $request->validated();
        $slots = $data['slots'] ?? null;
        unset($data['slots']);

        try {
            $series = $this->seriesService->update($series, $data, $slots);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->seriesPayload($series)]);
    }

    public function activate(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        try {
            $series = $this->seriesService->activate($series);
        } catch (PlanQuotaException|ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->seriesPayload($series)]);
    }

    public function pause(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        try {
            $series = $this->seriesService->pause($series);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->seriesPayload($series)]);
    }

    public function close(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        $series = $this->seriesService->close($series);

        return response()->json(['success' => true, 'data' => $this->seriesPayload($series)]);
    }

    public function generateSessions(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );
        $days = max(1, min(60, (int) $request->input('days', 14)));
        $created = $this->scheduler->generateForSeries($series, $days);

        return response()->json(['success' => true, 'data' => ['created' => $created]]);
    }

    public function approveBooking(Request $request): JsonResponse
    {
        $booking = ScrimBooking::with('session.series')->findOrFail((int) $request->input('booking_id'));
        $this->seriesService->findOwnedOrFail((int) $booking->session->scrim_series_id, (int) $request->user()->id);

        try {
            $booking = $this->bookingService->approve($booking, (int) $request->user()->id);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->bookingPayload($booking)]);
    }

    public function rejectBooking(Request $request): JsonResponse
    {
        $booking = ScrimBooking::with('session.series')->findOrFail((int) $request->input('booking_id'));
        $this->seriesService->findOwnedOrFail((int) $booking->session->scrim_series_id, (int) $request->user()->id);

        try {
            $booking = $this->bookingService->reject($booking, (int) $request->user()->id, $request->input('reason'));
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->bookingPayload($booking)]);
    }

    public function registerTeam(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'name' => ['required_without:team_id', 'nullable', 'string', 'max:40'],
            'short_name' => ['nullable', 'string', 'max:6'],
            'country' => ['nullable', 'string', 'max:4'],
        ]);

        try {
            $booking = $this->bookingService->registerManually(
                (int) $session->id,
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->bookingPayload($booking)], 201);
    }

    public function lockSession(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        try {
            $session = $this->matchService->lockAndCreateMatches($session);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->sessionPayload($session)]);
    }

    public function unlockSession(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        if ($session->status !== ScrimSessionStatus::Locked) {
            return response()->json([
                'success' => false,
                'message' => 'Only locked sessions can be unlocked.',
            ], 422);
        }

        $session->update(['status' => ScrimSessionStatus::Open]);

        return response()->json([
            'success' => true,
            'message' => 'Session unlocked and reopened for bookings.',
            'data' => $this->sessionPayload($session->fresh()),
        ]);
    }

    public function createSessionMatch(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'map' => ['nullable', 'string', 'max:60'],
            'match_number' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $match = $this->matchService->createManualMatch($session, $data);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Match '{$match->name}' added to session.",
            'data' => [
                'id' => $match->id,
                'match_number' => $match->match_number,
                'name' => $match->name,
                'status' => $match->status instanceof \BackedEnum ? $match->status->value : $match->status,
            ],
        ], 201);
    }

    public function publishRoom(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'string', 'max:64'],
            'room_password' => ['nullable', 'string', 'max:64'],
            'publish_room' => ['sometimes', 'boolean'],
        ]);

        try {
            $match = $this->matchService->publishRoom($session, $data);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'data' => [
                'match_id' => $match->id,
                'room_id' => $match->room_id,
                'room_published_at' => $match->room_published_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seriesPayload(\App\Models\ScrimSeries $series): array
    {
        $series->loadMissing(['game', 'slotTemplates']);

        return [
            'id' => $series->id,
            'name' => $series->name,
            'slug' => $series->slug,
            'description' => $series->description,
            'mode' => $series->mode instanceof \BackedEnum ? $series->mode->value : $series->mode,
            'status' => $series->status instanceof \BackedEnum ? $series->status->value : $series->status,
            'start_date' => $series->start_date?->toDateString(),
            'end_date' => $series->end_date?->toDateString(),
            'days_of_week' => $series->days_of_week,
            'matches_per_session' => $series->matches_per_session,
            'max_teams_per_slot' => $series->max_teams_per_slot,
            'max_players_per_team' => $series->max_players_per_team,
            'auto_confirm_bookings' => (bool) $series->auto_confirm_bookings,
            'game' => $series->game ? ['id' => $series->game->id, 'name' => $series->game->name] : null,
            'slots' => $series->slotTemplates->map(static fn ($s) => [
                'id' => $s->id,
                'label' => $s->displayLabel(),
                'start_time' => substr((string) $s->start_time, 0, 5),
                'end_time' => substr((string) $s->end_time, 0, 5),
                'capacity' => $s->capacity,
                'is_active' => $s->is_active,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(ScrimSession $session): array
    {
        $session->loadMissing(['slotTemplate', 'bookings.team', 'matches.teams', 'standings.team']);

        return [
            'id' => $session->id,
            'session_date' => $session->session_date?->toDateString(),
            'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
            'starts_at' => $session->starts_at?->toIso8601String(),
            'ends_at' => $session->ends_at?->toIso8601String(),
            'slot' => $session->slotTemplate ? [
                'id' => $session->slotTemplate->id,
                'label' => $session->slotTemplate->displayLabel(),
                'capacity' => $session->slotTemplate->resolvedCapacity(),
            ] : null,
            'bookings' => $session->bookings->map(fn ($b) => $this->bookingPayload($b))->values()->all(),
            'matches' => $session->matches->map(static fn ($m) => [
                'id' => $m->id,
                'match_number' => $m->match_number,
                'name' => $m->name,
                'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
                'room_published' => $m->hasPublishedRoom(),
                'room_id' => $m->room_id,
                'room_password' => $m->room_password,
            ])->values()->all(),
            'standings' => $session->standings->map(static fn ($row) => [
                'rank' => $row->rank,
                'points' => $row->points,
                'kills' => $row->kills,
                'wins' => $row->wins,
                'team' => $row->team ? ['id' => $row->team->id, 'name' => $row->team->name] : null,
            ])->values()->all(),
            'pending_count' => $session->bookings->where('status', ScrimBookingStatus::Pending)->count(),
            'confirmed_count' => $session->bookings->where('status', ScrimBookingStatus::Confirmed)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(ScrimBooking $booking): array
    {
        return [
            'id' => $booking->id,
            'reference_code' => $booking->reference_code,
            'status' => $booking->status instanceof \BackedEnum ? $booking->status->value : $booking->status,
            'slot' => $booking->slot !== null ? (int) $booking->slot : null,
            'rejection_reason' => $booking->rejection_reason,
            'created_at' => $booking->created_at?->toIso8601String(),
            'team' => $booking->team ? [
                'id' => $booking->team->id,
                'name' => $booking->team->name,
                'short_name' => $booking->team->short_name,
            ] : null,
        ];
    }
}
