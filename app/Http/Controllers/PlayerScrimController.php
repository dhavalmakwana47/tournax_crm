<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Services\Scrim\ScrimBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PlayerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimBookingService $bookingService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $userId = (int) $request->user()->id;
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $seriesFilter = $request->integer('series_id') ?: null;
        $focusBookingId = $request->integer('booking') ?: null;

        $series = ScrimSeries::query()
            ->with(['game', 'slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->where('status', ScrimSeriesStatus::Active)
            ->orderBy('name')
            ->get()
            ->map(static fn (ScrimSeries $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'mode' => $s->mode instanceof \BackedEnum ? $s->mode->value : $s->mode,
                'game' => $s->game?->name,
                'days_of_week' => $s->days_of_week,
                'url' => '/scrims/'.$s->slug,
                'register_url' => '/scrims/'.$s->slug.'/register',
            ]);

        $sessionsQuery = ScrimSession::query()
            ->with(['series.game', 'slotTemplate', 'bookings' => fn ($q) => $q->whereIn('status', [
                ScrimBookingStatus::Confirmed->value,
                ScrimBookingStatus::Pending->value,
            ])])
            ->where('status', ScrimSessionStatus::Open)
            ->whereHas('series', fn ($q) => $q->where('status', ScrimSeriesStatus::Active))
            ->whereDate('session_date', $date)
            ->where(function ($q): void {
                $q->whereNull('booking_opens_at')->orWhere('booking_opens_at', '<=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('booking_closes_at')->orWhere('booking_closes_at', '>=', now());
            })
            ->orderBy('starts_at');

        if ($seriesFilter) {
            $sessionsQuery->where('scrim_series_id', $seriesFilter);
        }

        $sessions = $sessionsQuery->get()->map(function (ScrimSession $session) {
            $capacity = $session->slotTemplate?->resolvedCapacity() ?? (int) $session->series->max_teams_per_slot;
            $confirmed = $session->bookings
                ->where('status', ScrimBookingStatus::Confirmed)
                ->count();
            $pending = $session->bookings
                ->where('status', ScrimBookingStatus::Pending)
                ->count();
            $occupied = $confirmed + $pending;
            $isFull = $occupied >= $capacity;

            return [
                'id' => $session->id,
                'series_id' => $session->scrim_series_id,
                'series_name' => $session->series->name,
                'series_slug' => $session->series->slug,
                'series_url' => '/scrims/'.$session->series->slug,
                'register_url' => '/scrims/'.$session->series->slug.'/register?date='.$session->session_date?->toDateString(),
                'game' => $session->series->game?->name,
                'mode' => $session->series->mode instanceof \BackedEnum
                    ? $session->series->mode->value
                    : $session->series->mode,
                'slot_label' => $session->slotTemplate?->displayLabel(),
                'starts_at' => \App\Support\TimeDisplay::time($session->starts_at),
                'booking_closes_at' => \App\Support\TimeDisplay::dateTimeShort($session->booking_closes_at),
                'confirmed_count' => $confirmed,
                'capacity' => $capacity,
                'spots_left' => max(0, $capacity - $occupied),
                'is_full' => $isFull,
                'waitlist_open' => false,
            ];
        });

        $teams = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);

        $teamIds = $teams->pluck('id');

        $bookings = ScrimBooking::with([
            'team.players',
            'session.series.game',
            'session.slotTemplate',
            'session.standings.team',
            'session.matches',
        ])
            ->where(function ($q) use ($userId, $teamIds): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $teamIds);
            })
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (ScrimBooking $b) => $this->formatBooking($b, $userId));

        $statusCounts = [
            'all' => $bookings->count(),
            'pending' => $bookings->where('status', ScrimBookingStatus::Pending->value)->count(),
            'confirmed' => $bookings->where('status', ScrimBookingStatus::Confirmed->value)->count(),
            'waitlisted' => $bookings->where('status', ScrimBookingStatus::Waitlisted->value)->count(),
            'rejected' => $bookings->where('status', ScrimBookingStatus::Rejected->value)->count(),
            'cancelled' => $bookings->where('status', ScrimBookingStatus::Cancelled->value)->count(),
        ];

        return Inertia::render('Player/Scrims', [
            'series' => $series,
            'sessions' => $sessions,
            'teams' => $teams,
            'bookings' => $bookings->values()->all(),
            'statusCounts' => $statusCounts,
            'filters' => [
                'date' => $date,
                'series_id' => $seriesFilter,
                'booking' => $focusBookingId,
            ],
        ]);
    }

    public function book(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:scrim_sessions,id'],
            'team_id' => ['required', 'integer', 'exists:teams,id'],
        ]);

        try {
            $this->bookingService->book(
                (int) $data['session_id'],
                (int) $data['team_id'],
                (int) $request->user()->id,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking submitted.');
    }

    public function cancel(Request $request, int $booking): RedirectResponse
    {
        $item = ScrimBooking::with('team')->findOrFail($booking);
        $userId = (int) $request->user()->id;

        if ((int) $item->booked_by !== $userId && (int) ($item->team?->owner_id ?? 0) !== $userId) {
            abort(403);
        }

        try {
            $this->bookingService->cancel($item, $userId);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking cancelled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooking(ScrimBooking $booking, int $userId): array
    {
        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : (string) $booking->status;
        $session = $booking->session;
        $series = $session?->series;
        $isConfirmed = $status === ScrimBookingStatus::Confirmed->value;
        $canCancel = in_array($status, [
            ScrimBookingStatus::Pending->value,
            ScrimBookingStatus::Confirmed->value,
            ScrimBookingStatus::Waitlisted->value,
        ], true) && (
            (int) $booking->booked_by === $userId
            || (int) ($booking->team?->owner_id ?? 0) === $userId
        );

        $standings = $isConfirmed
            ? ($session?->standings ?? collect())->map(static fn ($row) => [
                'rank' => (int) $row->rank,
                'points' => (int) $row->points,
                'kills' => (int) $row->kills,
                'wins' => (int) $row->wins,
                'matches' => (int) $row->matches,
                'team_id' => $row->team_id,
                'team_name' => $row->team?->name,
                'short_name' => $row->team?->short_name,
                'is_mine' => (int) $row->team_id === (int) $booking->team_id,
            ])->values()->all()
            : [];

        $rooms = $isConfirmed
            ? ($session?->matches ?? collect())->map(static fn ($m) => [
                'id' => $m->id,
                'match_number' => $m->match_number,
                'name' => $m->name ?: 'Match #'.($m->match_number ?? $m->id),
                'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
                'room_published' => $m->hasPublishedRoom(),
                'room_id' => $m->hasPublishedRoom() ? $m->room_id : null,
                'room_password' => $m->hasPublishedRoom() ? $m->room_password : null,
                'room_published_at' => $m->room_published_at?->diffForHumans(),
            ])->values()->all()
            : [];

        $players = ($booking->team?->players ?? collect())->map(static fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'game_uid' => $p->game_uid,
            'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
        ])->values()->all();

        return [
            'id' => $booking->id,
            'reference_code' => $booking->reference_code,
            'status' => $status,
            'status_label' => Str::headline($status),
            'rejection_reason' => $booking->rejection_reason,
            'can_cancel' => $canCancel,
            'team_id' => $booking->team_id,
            'team_name' => $booking->team?->name,
            'short_name' => $booking->team?->short_name,
            'player_count' => count($players),
            'players' => $players,
            'series_name' => $series?->name,
            'series_slug' => $series?->slug,
            'series_url' => $series ? '/scrims/'.$series->slug : null,
            'register_url' => $series
                ? '/scrims/'.$series->slug.'/register'.($session?->session_date ? '?date='.$session->session_date->toDateString() : '')
                : null,
            'game' => $series?->game?->name,
            'mode' => $series?->mode instanceof \BackedEnum ? $series->mode->value : $series?->mode,
            'slot_label' => $session?->slotTemplate?->displayLabel(),
            'session_date' => $session?->session_date?->toDateString(),
            'session_date_label' => $session?->session_date?->format('M d, Y'),
            'starts_at' => \App\Support\TimeDisplay::time($session?->starts_at),
            'session_status' => $session?->status instanceof \BackedEnum
                ? $session->status->value
                : $session?->status,
            'session_id' => $booking->scrim_session_id,
            'created_at' => $booking->created_at?->diffForHumans(),
            'reviewed_at' => $booking->reviewed_at?->diffForHumans(),
            'has_standings' => count($standings) > 0,
            'has_published_room' => collect($rooms)->contains(fn (array $r): bool => (bool) $r['room_published']),
            'standings' => $standings,
            'rooms' => $rooms,
            'my_standing' => collect($standings)->firstWhere('is_mine', true),
        ];
    }
}
