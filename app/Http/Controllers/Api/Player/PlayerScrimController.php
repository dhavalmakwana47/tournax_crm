<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Enums\PlayerRole;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Http\Controllers\Controller;
use App\Models\PlayerSquadPreset;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Services\Scrim\ScrimBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlayerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimBookingService $bookingService,
    ) {}

    public function series(Request $request): JsonResponse
    {
        $gameId = $request->integer('game_id') ?: null;
        $search = trim((string) $request->input('q', ''));

        $query = ScrimSeries::query()
            ->with(['game', 'slotTemplates' => fn ($q) => $q->where('is_active', true)])
            ->withCount([
                'sessions as open_sessions_count' => fn ($q) => $q
                    ->where('status', ScrimSessionStatus::Open->value)
                    ->whereDate('session_date', '>=', now()->toDateString()),
            ])
            ->where('status', ScrimSeriesStatus::Active)
            ->orderBy('name');

        if ($gameId) {
            $query->where('game_id', $gameId);
        }

        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->whereRaw('LOWER(name) like ?', [$term]);
        }

        $rows = $query->get()
            ->map(static fn (ScrimSeries $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'description' => $s->description,
                'mode' => $s->mode instanceof \BackedEnum ? $s->mode->value : $s->mode,
                'days_of_week' => $s->days_of_week,
                'matches_per_session' => $s->matches_per_session,
                'max_teams_per_slot' => $s->max_teams_per_slot,
                'max_players_per_team' => max(1, (int) $s->max_players_per_team),
                'open_sessions_count' => (int) ($s->open_sessions_count ?? 0),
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
        $userId = (int) $request->user()->id;
        $seriesId = $request->integer('scrim_series_id') ?: null;
        $gameId = $request->integer('game_id') ?: null;
        $search = trim((string) $request->input('q', ''));
        $date = $request->input('date');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(50, (int) $request->input('per_page', 15)));

        $userTeamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id')
            ->all();

        $query = ScrimSession::query()
            ->with([
                'series.game',
                'slotTemplate',
                'bookings' => fn ($q) => $q
                    ->with('team:id,name,short_name')
                    ->whereIn('status', [
                        ScrimBookingStatus::Confirmed->value,
                        ScrimBookingStatus::Pending->value,
                    ]),
            ])
            ->where('status', ScrimSessionStatus::Open)
            ->whereHas('series', function ($q) use ($gameId, $search): void {
                $q->where('status', ScrimSeriesStatus::Active);
                if ($gameId) {
                    $q->where('game_id', $gameId);
                }
                if ($search !== '') {
                    $term = '%'.mb_strtolower($search).'%';
                    $q->whereRaw('LOWER(name) like ?', [$term]);
                }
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

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $now = now();

        $sessions = collect($paginator->items())->map(function (ScrimSession $session) use ($now, $userId, $userTeamIds) {
            $capacity = $session->slotTemplate?->resolvedCapacity() ?? (int) $session->series->max_teams_per_slot;
            $confirmed = $session->bookings
                ->where('status', ScrimBookingStatus::Confirmed)
                ->count();
            $pending = $session->bookings
                ->where('status', ScrimBookingStatus::Pending)
                ->count();
            $occupied = $confirmed + $pending;
            $isFull = $occupied >= $capacity;
            $isOpened = $session->booking_opens_at === null || $session->booking_opens_at->lte($now);
            $isClosed = $session->booking_closes_at !== null && $session->booking_closes_at->lt($now);

            $myBooking = $session->bookings->first(static function (ScrimBooking $b) use ($userId, $userTeamIds): bool {
                return (int) $b->booked_by === $userId || in_array((int) $b->team_id, $userTeamIds, true);
            });

            return [
                'id' => $session->id,
                'session_date' => $session->session_date?->toDateString(),
                'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
                'booking_opens_at' => $session->booking_opens_at?->toIso8601String(),
                'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
                'is_bookable' => $isOpened && ! $isClosed && ! $isFull && $myBooking === null,
                'confirmed_count' => $confirmed,
                'capacity' => $capacity,
                'spots_left' => max(0, $capacity - $occupied),
                'is_full' => $isFull,
                'my_booking' => $myBooking ? [
                    'id' => $myBooking->id,
                    'reference_code' => $myBooking->reference_code,
                    'status' => $myBooking->status instanceof \BackedEnum
                        ? $myBooking->status->value
                        : (string) $myBooking->status,
                    'team_name' => $myBooking->team?->name,
                ] : null,
                'series' => [
                    'id' => $session->series->id,
                    'name' => $session->series->name,
                    'max_players_per_team' => max(1, (int) $session->series->max_players_per_team),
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
        })->values();

        return response()->json([
            'success' => true,
            'data' => $sessions,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function book(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $base = $request->validate([
            'session_id' => ['required', 'integer', 'exists:scrim_sessions,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'preset_id' => ['nullable', 'integer', 'exists:player_squad_presets,id'],
        ]);

        /** @var ScrimSession $session */
        $session = ScrimSession::with('series')->findOrFail((int) $base['session_id']);
        $maxPlayers = max(1, (int) ($session->series?->max_players_per_team ?? 4));

        if (! empty($base['preset_id'])) {
            $preset = PlayerSquadPreset::query()
                ->with('players')
                ->where('user_id', $userId)
                ->whereKey((int) $base['preset_id'])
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

            $payload = [
                'name' => (string) $preset->name,
                'short_name' => $preset->short_name,
                'country' => $preset->country,
                'players' => $players,
            ];
        } elseif (! empty($base['team_id'])) {
            $payload = [
                'team_id' => (int) $base['team_id'],
            ];
        } else {
            $payload = $request->validate([
                'name' => ['required', 'string', 'min:2', 'max:40'],
                'short_name' => ['nullable', 'string', 'max:6'],
                'country' => ['nullable', 'string', 'max:4'],
                'players' => ['required', 'array', 'min:1', 'max:'.$maxPlayers],
                'players.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
                'players.*.name' => ['required', 'string', 'min:1', 'max:20'],
                'players.*.game_uid' => ['required', 'string', 'regex:/^\d{2,18}$/'],
                'players.*.role' => ['required', Rule::enum(PlayerRole::class)],
                'players.*.country' => ['nullable', 'string', 'max:3'],
            ], [
                'name.required' => 'Please enter your team or squad name.',
                'players.required' => 'Please add at least one player to your roster.',
                'players.max' => "Roster exceeds the maximum {$maxPlayers} players allowed per team for this scrim.",
                'players.*.name.required' => 'Each player must have an in-game name (IGN).',
                'players.*.game_uid.required' => 'Each player must have a valid numeric Game UID.',
                'players.*.game_uid.regex' => 'Each player Game UID must contain only 2 to 18 digits (numbers only).',
                'players.*.role.required' => 'Please choose a role for each player.',
            ]);
        }

        try {
            $booking = $this->bookingService->registerPlayer(
                (int) $base['session_id'],
                $userId,
                $payload,
            );
        } catch (ScrimException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }

        $teamName = $booking->team?->name ?? 'Squad';

        return response()->json([
            'success' => true,
            'message' => "Booking submitted for '{$teamName}'. Reference code: {$booking->reference_code}",
            'data' => $this->bookingPayload($booking, true),
        ], 201);
    }

    public function myBookings(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $status = strtolower(trim((string) $request->input('status', 'all')));
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(50, (int) $request->input('per_page', 15)));

        $teamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        $baseQuery = ScrimBooking::query()
            ->where(function ($q) use ($userId, $teamIds): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $teamIds);
            });

        $rawCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($rawCounts[ScrimBookingStatus::Pending->value] ?? 0);
        $confirmed = (int) ($rawCounts[ScrimBookingStatus::Confirmed->value] ?? 0);
        $rejected = (int) ($rawCounts[ScrimBookingStatus::Rejected->value] ?? 0);
        $cancelled = (int) ($rawCounts[ScrimBookingStatus::Cancelled->value] ?? 0);
        $waitlisted = (int) ($rawCounts[ScrimBookingStatus::Waitlisted->value] ?? 0);

        $listQuery = (clone $baseQuery)
            ->with(['team', 'session.series.game', 'session.slotTemplate', 'session.standings.team', 'session.matches'])
            ->orderByDesc('created_at');

        if ($status !== '' && $status !== 'all') {
            $listQuery->where('status', $status);
        }

        $paginator = $listQuery->paginate($perPage, ['*'], 'page', $page);

        $bookings = collect($paginator->items())
            ->map(fn (ScrimBooking $b) => $this->bookingPayload($b, true))
            ->values();

        return response()->json([
            'success' => true,
            'counts' => [
                'all' => $pending + $confirmed + $rejected + $cancelled + $waitlisted,
                'pending' => $pending,
                'confirmed' => $confirmed,
                'waitlisted' => $waitlisted,
                'rejected' => $rejected,
                'cancelled' => $cancelled,
            ],
            'data' => $bookings,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scrim_series_id' => ['required', 'integer', 'exists:scrim_series,id'],
            'reference_code' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        $result = $this->bookingService->lookupStatus(
            (int) $data['scrim_series_id'],
            (string) $data['reference_code'],
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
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

        if ($booking->status === ScrimBookingStatus::Confirmed) {
            return response()->json([
                'success' => false,
                'message' => 'Confirmed bookings cannot be cancelled. Please contact the organizer.',
            ], 422);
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
