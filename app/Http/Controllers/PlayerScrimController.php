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

        $series = ScrimSeries::query()
            ->with(['game', 'slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->where('status', ScrimSeriesStatus::Active)
            ->orderBy('name')
            ->get()
            ->map(static fn (ScrimSeries $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'mode' => $s->mode instanceof \BackedEnum ? $s->mode->value : $s->mode,
                'game' => $s->game?->name,
                'days_of_week' => $s->days_of_week,
            ]);

        $sessions = ScrimSession::query()
            ->with(['series.game', 'slotTemplate', 'bookings' => fn ($q) => $q->where('status', ScrimBookingStatus::Confirmed)])
            ->where('status', ScrimSessionStatus::Open)
            ->whereHas('series', fn ($q) => $q->where('status', ScrimSeriesStatus::Active))
            ->whereDate('session_date', $date)
            ->orderBy('starts_at')
            ->get()
            ->map(function (ScrimSession $session) {
                $capacity = $session->slotTemplate?->resolvedCapacity() ?? (int) $session->series->max_teams_per_slot;

                return [
                    'id' => $session->id,
                    'series_name' => $session->series->name,
                    'game' => $session->series->game?->name,
                    'slot_label' => $session->slotTemplate?->displayLabel(),
                    'starts_at' => $session->starts_at?->format('H:i'),
                    'confirmed_count' => $session->bookings->count(),
                    'capacity' => $capacity,
                    'spots_left' => max(0, $capacity - $session->bookings->count()),
                ];
            });

        $teams = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);

        $bookings = ScrimBooking::with(['team', 'session.series', 'session.slotTemplate', 'session.standings'])
            ->where(function ($q) use ($userId, $teams): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $teams->pluck('id'));
            })
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(static fn (ScrimBooking $b) => [
                'id' => $b->id,
                'status' => $b->status instanceof \BackedEnum ? $b->status->value : $b->status,
                'team_name' => $b->team?->name,
                'series_name' => $b->session?->series?->name,
                'slot_label' => $b->session?->slotTemplate?->displayLabel(),
                'session_date' => $b->session?->session_date?->toDateString(),
                'has_standings' => ($b->session?->standings?->count() ?? 0) > 0,
                'session_id' => $b->session_id,
            ]);

        return Inertia::render('Player/Scrims', [
            'series' => $series,
            'sessions' => $sessions,
            'teams' => $teams,
            'bookings' => $bookings,
            'filters' => ['date' => $date],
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
}
