<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\PlayerSquadPreset;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Services\Player\PlayerSquadService;
use App\Services\Scrim\ScrimBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PlayerScrimController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(
        private readonly ScrimBookingService $bookingService,
        private readonly PlayerSquadService $squadService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $userId = (int) $request->user()->id;
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $seriesFilter = $request->integer('series_id') ?: null;
        $page = max(1, (int) $request->query('page', 1));

        $series = ScrimSeries::query()
            ->with(['game', 'slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->where('status', ScrimSeriesStatus::Active)
            ->orderBy('name')
            ->get()
            ->map(static fn (ScrimSeries $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'whatsapp_number' => $s->whatsappDigits(),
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

        $paginator = $sessionsQuery->paginate(self::PER_PAGE, ['*'], 'page', $page)->withQueryString();

        $sessions = collect($paginator->items())->map(function (ScrimSession $session) {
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
                'whatsapp_number' => $session->series->whatsappDigits(),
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
        })->values()->all();

        $presets = $this->squadService->listPresetsForUser($userId);

        return Inertia::render('Player/Scrims', [
            'series' => $series,
            'sessions' => $sessions,
            'presets' => $presets,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'date' => $date,
                'series_id' => $seriesFilter,
                'page' => $page,
            ],
        ]);
    }

    public function book(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:scrim_sessions,id'],
            'preset_id' => ['required', 'integer', 'exists:player_squad_presets,id'],
        ]);

        $preset = PlayerSquadPreset::query()
            ->with('players')
            ->where('user_id', $userId)
            ->whereKey((int) $data['preset_id'])
            ->first();

        if ($preset === null) {
            throw ValidationException::withMessages([
                'preset_id' => 'Select one of your saved squad presets.',
            ]);
        }

        $players = $preset->players->map(static fn ($row): array => [
            'user_id' => $row->user_id ? (int) $row->user_id : null,
            'name' => (string) $row->name,
            'game_uid' => (string) $row->game_uid,
            'role' => (string) $row->role,
            'country' => $row->country,
        ])->values()->all();

        if ($players === []) {
            throw ValidationException::withMessages([
                'preset_id' => 'This preset has no players. Edit it under My Squads first.',
            ]);
        }

        try {
            $booking = $this->bookingService->registerPlayer(
                (int) $data['session_id'],
                $userId,
                [
                    'name' => (string) $preset->name,
                    'short_name' => $preset->short_name,
                    'country' => $preset->country,
                    'players' => $players,
                ],
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        $ref = $booking->reference_code ? '&ref='.urlencode((string) $booking->reference_code) : '';

        return redirect('/player/requests?type=scrims&status=pending'.$ref)
            ->with('success', 'Booking submitted with preset “'.$preset->name.'”. Track it under Scrim Requests.');
    }

    public function cancel(Request $request, int $booking): RedirectResponse
    {
        $item = ScrimBooking::with('team')->findOrFail($booking);
        $userId = (int) $request->user()->id;

        if ((int) $item->booked_by !== $userId && (int) ($item->team?->owner_id ?? 0) !== $userId) {
            abort(403);
        }

        if ($item->status === ScrimBookingStatus::Confirmed) {
            return back()->with('error', 'Confirmed bookings cannot be cancelled. Please contact the organizer.');
        }

        try {
            $this->bookingService->cancel($item, $userId);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking cancelled.');
    }
}
