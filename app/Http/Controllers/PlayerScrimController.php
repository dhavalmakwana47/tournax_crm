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
        $seriesFilter = $request->integer('series_id') ?: null;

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
            ];
        });

        $teams = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->orderBy('name')
            ->get(['id', 'name', 'short_name']);

        return Inertia::render('Player/Scrims', [
            'series' => $series,
            'sessions' => $sessions,
            'teams' => $teams,
            'filters' => [
                'date' => $date,
                'series_id' => $seriesFilter,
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
            $booking = $this->bookingService->book(
                (int) $data['session_id'],
                (int) $data['team_id'],
                (int) $request->user()->id,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        $ref = $booking->reference_code ? '&ref='.urlencode((string) $booking->reference_code) : '';

        return redirect('/player/requests?type=scrims&status=pending'.$ref)
            ->with('success', 'Booking submitted. Track it under Scrim Requests.');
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
