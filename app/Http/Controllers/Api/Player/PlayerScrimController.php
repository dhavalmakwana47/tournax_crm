<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Http\Controllers\Controller;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Services\Scrim\ScrimBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimBookingService $bookingService,
    ) {}

    public function series(Request $request): JsonResponse
    {
        $rows = ScrimSeries::query()
            ->with(['game', 'slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->where('status', ScrimSeriesStatus::Active)
            ->orderBy('name')
            ->get()
            ->map(static fn (ScrimSeries $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'mode' => $s->mode instanceof \BackedEnum ? $s->mode->value : $s->mode,
                'days_of_week' => $s->days_of_week,
                'matches_per_session' => $s->matches_per_session,
                'max_teams_per_slot' => $s->max_teams_per_slot,
                'auto_confirm_bookings' => (bool) $s->auto_confirm_bookings,
                'game' => $s->game ? ['id' => $s->game->id, 'name' => $s->game->name] : null,
                'slots' => $s->slotTemplates->map(static fn ($slot) => [
                    'id' => $slot->id,
                    'label' => $slot->displayLabel(),
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                    'capacity' => $slot->resolvedCapacity(),
                ])->values()->all(),
            ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function openSessions(Request $request): JsonResponse
    {
        $seriesId = $request->integer('scrim_series_id') ?: null;
        $date = $request->input('date');

        $query = ScrimSession::query()
            ->with(['series.game', 'slotTemplate', 'bookings' => fn ($q) => $q->whereIn('status', [
                ScrimBookingStatus::Confirmed->value,
                ScrimBookingStatus::Pending->value,
            ])])
            ->where('status', ScrimSessionStatus::Open)
            ->whereHas('series', fn ($q) => $q->where('status', ScrimSeriesStatus::Active))
            ->where(function ($q): void {
                $q->whereNull('booking_opens_at')->orWhere('booking_opens_at', '<=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('booking_closes_at')->orWhere('booking_closes_at', '>=', now());
            })
            ->orderBy('session_date')
            ->orderBy('starts_at');

        if ($seriesId) {
            $query->where('scrim_series_id', $seriesId);
        }

        if (is_string($date) && $date !== '') {
            $query->whereDate('session_date', $date);
        } else {
            $query->whereDate('session_date', '>=', now()->toDateString());
        }

        $sessions = $query->limit(100)->get()->map(function (ScrimSession $session) {
            $capacity = $session->slotTemplate?->resolvedCapacity() ?? (int) $session->series->max_teams_per_slot;
            $confirmed = $session->bookings
                ->where('status', ScrimBookingStatus::Confirmed)
                ->count();
            $pending = $session->bookings
                ->where('status', ScrimBookingStatus::Pending)
                ->count();
            $occupied = $confirmed + $pending;

            return [
                'id' => $session->id,
                'session_date' => $session->session_date?->toDateString(),
                'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
                'confirmed_count' => $confirmed,
                'capacity' => $capacity,
                'spots_left' => max(0, $capacity - $occupied),
                'is_full' => $occupied >= $capacity,
                'series' => [
                    'id' => $session->series->id,
                    'name' => $session->series->name,
                    'mode' => $session->series->mode instanceof \BackedEnum
                        ? $session->series->mode->value
                        : $session->series->mode,
                    'game' => $session->series->game
                        ? ['id' => $session->series->game->id, 'name' => $session->series->game->name]
                        : null,
                ],
                'slot' => $session->slotTemplate ? [
                    'id' => $session->slotTemplate->id,
                    'label' => $session->slotTemplate->displayLabel(),
                ] : null,
            ];
        });

        return response()->json(['success' => true, 'data' => $sessions]);
    }

    public function book(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:scrim_sessions,id'],
            'team_id' => ['required', 'integer', 'exists:teams,id'],
        ]);

        try {
            $booking = $this->bookingService->book(
                (int) $data['session_id'],
                (int) $data['team_id'],
                (int) $request->user()->id,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->bookingPayload($booking)], 201);
    }

    public function myBookings(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $teamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        $bookings = ScrimBooking::with(['team', 'session.series.game', 'session.slotTemplate', 'session.standings.team', 'session.matches'])
            ->where(function ($q) use ($userId, $teamIds): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $teamIds);
            })
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn (ScrimBooking $b) => $this->bookingPayload($b, true));

        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $booking = ScrimBooking::findOrFail((int) $request->input('booking_id'));
        $userId = (int) $request->user()->id;

        if ((int) $booking->booked_by !== $userId
            && (int) ($booking->team?->owner_id ?? 0) !== $userId) {
            $booking->loadMissing('team');
            if ((int) ($booking->team?->owner_id ?? 0) !== $userId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
        }

        try {
            $booking = $this->bookingService->cancel($booking, $userId);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $this->bookingPayload($booking)]);
    }

    public function sessionStandings(Request $request): JsonResponse
    {
        $session = ScrimSession::with(['standings.team', 'series'])
            ->findOrFail((int) $request->input('session_id'));

        return response()->json([
            'success' => true,
            'data' => [
                'session_id' => $session->id,
                'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
                'series' => $session->series ? [
                    'id' => $session->series->id,
                    'name' => $session->series->name,
                ] : null,
                'standings' => $session->standings->map(static fn ($row) => [
                    'rank' => $row->rank,
                    'points' => $row->points,
                    'kills' => $row->kills,
                    'wins' => $row->wins,
                    'matches' => $row->matches,
                    'team' => $row->team ? [
                        'id' => $row->team->id,
                        'name' => $row->team->name,
                        'short_name' => $row->team->short_name,
                    ] : null,
                ])->values(),
            ],
        ]);
    }

    public function matchRoom(Request $request): JsonResponse
    {
        $session = ScrimSession::with(['matches', 'bookings'])
            ->findOrFail((int) $request->input('session_id'));
        $userId = (int) $request->user()->id;

        $hasAccess = $session->bookings
            ->where('status', ScrimBookingStatus::Confirmed)
            ->contains(function (ScrimBooking $b) use ($userId): bool {
                return (int) $b->booked_by === $userId
                    || (int) ($b->team?->owner_id ?? 0) === $userId;
            });

        if (! $hasAccess) {
            // Also allow team players
            $teamIds = $session->bookings
                ->where('status', ScrimBookingStatus::Confirmed)
                ->pluck('team_id');
            $hasAccess = Team::query()
                ->whereIn('id', $teamIds)
                ->where(function ($q) use ($userId): void {
                    $q->where('owner_id', $userId)
                        ->orWhereHas('players', fn ($p) => $p->where('user_id', $userId));
                })
                ->exists();
        }

        if (! $hasAccess) {
            return response()->json(['success' => false, 'message' => 'Room credentials are only available to confirmed teams.'], 403);
        }

        $matches = $session->matches->map(static fn ($m) => [
            'id' => $m->id,
            'match_number' => $m->match_number,
            'name' => $m->name,
            'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
            'room_published' => $m->hasPublishedRoom(),
            'room_id' => $m->hasPublishedRoom() ? $m->room_id : null,
            'room_password' => $m->hasPublishedRoom() ? $m->room_password : null,
            'room_published_at' => $m->room_published_at?->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'data' => $matches]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(ScrimBooking $booking, bool $withSession = false): array
    {
        $booking->loadMissing([
            'team.players',
            'session.series.game',
            'session.slotTemplate',
            'session.standings',
            'session.matches',
        ]);

        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : $booking->status;
        $isConfirmed = $status === ScrimBookingStatus::Confirmed->value;
        $hasStandings = $isConfirmed && ($booking->session?->standings?->count() ?? 0) > 0;
        $hasPublishedRoom = $isConfirmed && ($booking->session?->matches ?? collect())
            ->contains(static fn ($m): bool => $m->hasPublishedRoom());

        $payload = [
            'id' => $booking->id,
            'reference_code' => $booking->reference_code,
            'status' => $status,
            'rejection_reason' => $booking->rejection_reason,
            'has_standings' => $hasStandings,
            'has_published_room' => $hasPublishedRoom,
            'team' => $booking->team ? [
                'id' => $booking->team->id,
                'name' => $booking->team->name,
                'short_name' => $booking->team->short_name,
                'players' => $booking->team->players->map(static fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'game_uid' => $p->game_uid,
                    'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                ])->values()->all(),
            ] : null,
        ];

        if ($withSession && $booking->session) {
            $payload['session'] = [
                'id' => $booking->session->id,
                'session_date' => $booking->session->session_date?->toDateString(),
                'status' => $booking->session->status instanceof \BackedEnum
                    ? $booking->session->status->value
                    : $booking->session->status,
                'starts_at' => $booking->session->starts_at?->toIso8601String(),
                'series' => $booking->session->series ? [
                    'id' => $booking->session->series->id,
                    'name' => $booking->session->series->name,
                    'slug' => $booking->session->series->slug,
                    'url' => '/scrims/'.$booking->session->series->slug,
                    'game' => $booking->session->series->game
                        ? ['id' => $booking->session->series->game->id, 'name' => $booking->session->series->game->name]
                        : null,
                ] : null,
                'slot' => $booking->session->slotTemplate ? [
                    'label' => $booking->session->slotTemplate->displayLabel(),
                ] : null,
            ];
        }

        return $payload;
    }
}
