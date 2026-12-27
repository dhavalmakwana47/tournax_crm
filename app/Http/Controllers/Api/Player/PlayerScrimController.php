<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Enums\PlayerRole;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Exceptions\TournamentPollException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\CastPollVoteRequest;
use App\Models\Game;
use App\Models\PlayerSquadPreset;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Services\PublicScrimService;
use App\Services\Scrim\ScrimBookingService;
use App\Services\Scrim\ScrimResultService;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlayerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimBookingService $bookingService,
        private readonly PublicScrimService $publicScrimService,
        private readonly ScrimResultService $resultService,
        private readonly TournamentPollService $pollService,
    ) {}

    public function series(Request $request): JsonResponse
    {
        $gameId = $request->integer('game_id') ?: null;
        $search = trim((string) $request->input('q', ''));

        $query = ScrimSeries::query()
            ->with([
                'game',
                'creator:id,name',
                'creator.organization:id,user_id,name,logo_path',
                'slotTemplates' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            ])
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
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) like ?', [$term])
                    ->orWhereRaw('LOWER(description) like ?', [$term]);
            });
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
                'whatsapp_number' => $s->whatsappDigits(),
                'game' => $s->game ? ['id' => $s->game->id, 'name' => $s->game->name] : null,
                'organizer_name' => $s->creator?->organization?->name ?? $s->creator?->name,
                'slots' => $s->slotTemplates->map(static fn ($slot) => [
                    'id' => $slot->id,
                    'label' => $slot->displayLabel(),
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                    'capacity' => $slot->resolvedCapacity(),
                ])->values()->all(),
            ]);

        $games = Game::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Game $g) => ['id' => $g->id, 'name' => $g->name])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => ['games' => $games],
        ]);
    }

    public function showSeries(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $date = $request->input('date');
        $dateStr = is_string($date) && $date !== '' ? $date : now()->toDateString();
        $period = is_string($request->input('period')) && $request->input('period') !== ''
            ? $request->input('period')
            : 'all';
        $from = is_string($request->input('from')) ? $request->input('from') : null;
        $to = is_string($request->input('to')) ? $request->input('to') : null;

        $series = ScrimSeries::query()
            ->with([
                'game:id,name,slug',
                'creator:id,name',
                'creator.organization:id,user_id,name,contact_email,description,logo_path',
                'creator.organization.links:id,organization_id,title,url,sort_order',
                'slotTemplates' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'pointSystem.rules' => fn ($q) => $q->orderBy('placement'),
            ])
            ->where('status', ScrimSeriesStatus::Active)
            ->findOrFail($seriesId);

        $userId = (int) $request->user()->id;
        $voterKey = $this->pollService->resolveVoterKey($userId, null, $request->ip());

        $sessionDates = ScrimSession::query()
            ->where('scrim_series_id', $series->id)
            ->whereIn('status', [
                ScrimSessionStatus::Open->value,
                ScrimSessionStatus::Locked->value,
                ScrimSessionStatus::Live->value,
                ScrimSessionStatus::Completed->value,
            ])
            ->whereDate('session_date', '>=', now()->subDays(7)->toDateString())
            ->orderBy('session_date')
            ->pluck('session_date')
            ->map(static fn ($d) => $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : (string) $d)
            ->unique()
            ->values()
            ->all();

        $detail = $this->publicScrimService->serializeSeriesDetail($series);
        $detail['public_url'] = $series->slug ? url('/scrims/'.$series->slug) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'series' => $detail,
                'date' => $dateStr,
                'session_dates' => $sessionDates,
                'sessions' => $this->publicScrimService->openSessionsForDate($series, $dateStr),
                'series_standings' => $this->resultService->getCumulativeStandingsPayload($series, $period, $from, $to),
                'polls' => $this->pollService->listForPublicScrim($series, $userId, $voterKey),
            ],
        ]);
    }

    public function seriesStandings(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $series = ScrimSeries::query()
            ->where('status', ScrimSeriesStatus::Active)
            ->findOrFail($seriesId);

        $period = is_string($request->input('period')) && $request->input('period') !== ''
            ? $request->input('period')
            : 'all';
        $from = is_string($request->input('from')) ? $request->input('from') : null;
        $to = is_string($request->input('to')) ? $request->input('to') : null;

        return response()->json([
            'success' => true,
            'data' => $this->resultService->getCumulativeStandingsPayload($series, $period, $from, $to),
        ]);
    }

    public function votePoll(CastPollVoteRequest $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $pollId = (int) $request->input('poll_id');
        $series = ScrimSeries::query()
            ->where('status', ScrimSeriesStatus::Active)
            ->findOrFail($seriesId);

        $voterKey = $this->pollService->resolveVoterKey(
            (int) $request->user()->id,
            null,
            $request->ip(),
        );

        try {
            $updated = $this->pollService->castScrimVote(
                $series,
                $pollId,
                $request->toDTO($voterKey),
            );
        } catch (TournamentPollException $e) {
            $statusCode = match (true) {
                str_contains(strtolower($e->getMessage()), 'sign in') => 401,
                str_contains(strtolower($e->getMessage()), 'registered') => 403,
                default => 422,
            };

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your vote has been recorded!',
            'data' => $updated,
        ]);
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
                'matches' => fn ($q) => $q->orderBy('match_number')->orderBy('id'),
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
                'matches_count' => $session->matches->count(),
                'next_match_label' => ($firstMatch = $session->matches->first())
                    ? \App\Support\TimeDisplay::dateTimeShort($firstMatch->scheduled_at)
                    : null,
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
                    'slug' => $session->series->slug,
                    'max_players_per_team' => max(1, (int) $session->series->max_players_per_team),
                    'whatsapp_number' => $session->series->whatsappDigits(),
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
                    'start_time' => substr((string) $session->slotTemplate->start_time, 0, 5),
                    'end_time' => substr((string) $session->slotTemplate->end_time, 0, 5),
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
            throw ValidationException::withMessages([
                'team_id' => 'Please book using a saved squad preset or enter a new squad.',
            ]);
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
            'scrim_series_id' => ['nullable', 'integer', 'exists:scrim_series,id'],
            'reference_code' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        if (! empty($data['scrim_series_id'])) {
            $result = $this->bookingService->lookupStatus(
                (int) $data['scrim_series_id'],
                (string) $data['reference_code'],
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        }

        $normalizedCode = strtoupper(trim((string) $data['reference_code']));
        /** @var ScrimBooking|null $booking */
        $booking = ScrimBooking::query()
            ->with(['team.players', 'session.slotTemplate', 'session.series'])
            ->whereRaw('UPPER(reference_code) = ?', [$normalizedCode])
            ->first();

        if ($booking === null) {
            return response()->json([
                'success' => true,
                'data' => [
                    'found' => false,
                    'query' => $normalizedCode,
                    'booking' => null,
                ],
            ]);
        }

        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : (string) $booking->status;

        return response()->json([
            'success' => true,
            'data' => [
                'found' => true,
                'query' => $normalizedCode,
                'booking' => [
                    'reference_code' => $booking->reference_code ?? $normalizedCode,
                    'series_name' => $booking->session?->series?->name,
                    'team_name' => $booking->team?->name,
                    'short_name' => $booking->team?->short_name,
                    'slot' => $booking->slot !== null ? (int) $booking->slot : null,
                    'player_count' => $booking->team?->players?->count() ?? 0,
                    'status' => $status,
                    'rejection_reason' => $booking->rejection_reason,
                    'session_label' => $booking->session?->slotTemplate?->displayLabel()
                        ?? \App\Support\TimeDisplay::time($booking->session?->starts_at),
                    'session_date' => $booking->session?->session_date?->toDateString(),
                    'submitted_at' => $booking->created_at?->toISOString(),
                    'reviewed_at' => $booking->reviewed_at?->toISOString(),
                ],
            ],
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $booking = ScrimBooking::with('team')->findOrFail((int) $request->input('booking_id'));
        $userId = (int) $request->user()->id;

        if ((int) $booking->booked_by !== $userId
            && (int) ($booking->team?->owner_id ?? 0) !== $userId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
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
                    'slug' => $session->series->slug,
                ] : null,
                'standings' => $session->standings->sortBy('rank')->map(static fn ($row) => [
                    'rank' => $row->rank,
                    'points' => $row->points,
                    'kills' => $row->kills,
                    'wins' => $row->wins,
                    'matches' => $row->matches,
                    'placement_points' => $row->placement_points ?? 0,
                    'kill_points' => $row->kill_points ?? 0,
                    'team' => $row->team ? [
                        'id' => $row->team->id,
                        'name' => $row->team->name,
                        'short_name' => $row->team->short_name,
                    ] : null,
                ])->values(),
            ],
        ]);
    }

    public function showLobby(Request $request): JsonResponse
    {
        $sessionId = (int) $request->input('session_id', $request->input('id'));
        $session = ScrimSession::query()
            ->with([
                'series.game:id,name,slug',
                'slotTemplate',
                'matches' => fn ($q) => $q->orderBy('match_number')->orderBy('id'),
                'bookings' => fn ($q) => $q->orderBy('slot')->orderBy('id'),
                'bookings.team:id,name,short_name,country,owner_id',
                'bookings.team.players:id,team_id,user_id,name,role',
                'standings.team:id,name,short_name',
            ])
            ->findOrFail($sessionId);

        $series = $session->series;
        $userId = (int) $request->user()->id;
        $capacity = $session->slotTemplate?->resolvedCapacity()
            ?? (int) ($series?->max_teams_per_slot ?? 0);

        $confirmedBookings = $session->bookings
            ->where('status', ScrimBookingStatus::Confirmed)
            ->values();
        $pendingCount = $session->bookings
            ->where('status', ScrimBookingStatus::Pending)
            ->count();
        $confirmedCount = $confirmedBookings->count();
        $occupied = $confirmedCount + $pendingCount;

        $status = $session->status instanceof \BackedEnum
            ? $session->status->value
            : (string) $session->status;
        $now = now();
        $opensAt = $session->booking_opens_at;
        $closesAt = $session->booking_closes_at;
        $withinWindow = ($opensAt === null || $now->gte($opensAt))
            && ($closesAt === null || $now->lte($closesAt));
        $hasOpenSpot = $capacity <= 0 || $occupied < $capacity;
        $bookable = $status === ScrimSessionStatus::Open->value && $withinWindow && $hasOpenSpot;

        $notBookableReason = null;
        if (! $bookable) {
            if ($status !== ScrimSessionStatus::Open->value) {
                $notBookableReason = match ($status) {
                    ScrimSessionStatus::Locked->value => 'Locked — booking closed',
                    ScrimSessionStatus::Live->value => 'Live — booking closed',
                    ScrimSessionStatus::Completed->value => 'Completed',
                    ScrimSessionStatus::Cancelled->value => 'Cancelled',
                    default => 'Not open for booking',
                };
            } elseif (! $hasOpenSpot) {
                $notBookableReason = 'Lobby full';
            } elseif ($opensAt !== null && $now->lt($opensAt)) {
                $notBookableReason = 'Opens '.\App\Support\TimeDisplay::dateTimeShort($opensAt);
            } elseif ($closesAt !== null && $now->gt($closesAt)) {
                $notBookableReason = 'Booking closed';
            } else {
                $notBookableReason = 'Not open for booking';
            }
        }

        $myBookingRecord = $session->bookings
            ->first(static function (ScrimBooking $b) use ($userId): bool {
                $bStatus = $b->status instanceof \BackedEnum ? $b->status->value : (string) $b->status;
                if (in_array($bStatus, [ScrimBookingStatus::Cancelled->value, ScrimBookingStatus::Rejected->value], true)) {
                    return false;
                }
                if ((int) $b->booked_by === $userId || (int) ($b->team?->owner_id ?? 0) === $userId) {
                    return true;
                }

                return $b->team?->players?->contains('user_id', $userId) ?? false;
            });

        $isConfirmedMember = $myBookingRecord !== null
            && $myBookingRecord->status === ScrimBookingStatus::Confirmed;

        $matches = $session->matches->map(static function ($m) use ($isConfirmedMember): array {
            $published = $m->hasPublishedRoom();

            return [
                'id' => $m->id,
                'match_number' => $m->match_number,
                'name' => $m->name,
                'map' => $m->map,
                'scheduled_at' => $m->scheduled_at?->toIso8601String(),
                'scheduled_label' => \App\Support\TimeDisplay::dateTimeShort($m->scheduled_at),
                'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
                'room_published' => $published,
                'room_published_at' => $m->room_published_at?->toIso8601String(),
                'room_id' => ($isConfirmedMember && $published) ? $m->room_id : null,
                'room_password' => ($isConfirmedMember && $published) ? $m->room_password : null,
            ];
        })->values()->all();

        $participants = $confirmedBookings
            ->filter(static fn (ScrimBooking $b): bool => $b->team !== null)
            ->values()
            ->map(static fn (ScrimBooking $b): array => [
                'booking_id' => $b->id,
                'slot_number' => $b->slot !== null ? (int) $b->slot : null,
                'team_id' => $b->team->id,
                'name' => $b->team->name,
                'short_name' => $b->team->short_name,
                'country' => $b->team->country,
                'players' => $b->team->players->map(static fn ($p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                ])->values()->all(),
            ])->all();

        $standings = $session->standings->sortBy('rank')->values()->map(static fn ($row): array => [
            'rank' => (int) $row->rank,
            'points' => (int) $row->points,
            'kills' => (int) $row->kills,
            'wins' => (int) $row->wins,
            'matches' => (int) $row->matches,
            'placement_points' => (int) ($row->placement_points ?? 0),
            'kill_points' => (int) ($row->kill_points ?? 0),
            'team' => $row->team ? [
                'id' => $row->team->id,
                'name' => $row->team->name,
                'short_name' => $row->team->short_name,
            ] : null,
        ])->all();

        return response()->json([
            'success' => true,
            'data' => [
                'lobby' => [
                    'id' => $session->id,
                    'series_id' => $series?->id,
                    'series_name' => $series?->name,
                    'series_slug' => $series?->slug,
                    'series_mode' => $series?->mode instanceof \BackedEnum ? $series->mode->value : $series?->mode,
                    'game_id' => $series?->game_id,
                    'game_name' => $series?->game?->name,
                    'max_players_per_team' => max(1, (int) ($series?->max_players_per_team ?? 4)),
                    'whatsapp_number' => $series?->whatsappDigits(),
                    'slot_label' => $session->slotTemplate?->displayLabel() ?? 'Lobby',
                    'session_date' => $session->session_date?->toDateString(),
                    'starts_at' => \App\Support\TimeDisplay::time($session->starts_at),
                    'ends_at' => \App\Support\TimeDisplay::time($session->ends_at),
                    'status' => $status,
                    'bookable' => $bookable,
                    'not_bookable_reason' => $notBookableReason,
                    'capacity' => $capacity,
                    'confirmed_count' => $confirmedCount,
                    'pending_count' => $pendingCount,
                    'spots_left' => $capacity > 0 ? max(0, $capacity - $occupied) : 0,
                    'booking_opens_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_opens_at),
                    'booking_closes_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_closes_at),
                    'has_standings' => count($standings) > 0,
                ],
                'my_booking' => $myBookingRecord ? [
                    'id' => $myBookingRecord->id,
                    'reference_code' => $myBookingRecord->reference_code,
                    'status' => $myBookingRecord->status instanceof \BackedEnum ? $myBookingRecord->status->value : (string) $myBookingRecord->status,
                    'slot' => $myBookingRecord->slot !== null ? (int) $myBookingRecord->slot : null,
                    'team_id' => $myBookingRecord->team_id,
                    'team_name' => $myBookingRecord->team?->name,
                    'team_short_name' => $myBookingRecord->team?->short_name,
                    'is_confirmed' => $isConfirmedMember,
                ] : null,
                'matches' => $matches,
                'participants' => $participants,
                'standings' => $standings,
            ],
        ]);
    }

    public function matchRoom(Request $request): JsonResponse
    {
        $session = ScrimSession::with(['matches', 'bookings.team.players'])
            ->findOrFail((int) $request->input('session_id'));
        $userId = (int) $request->user()->id;

        $myBooking = $session->bookings
            ->where('status', ScrimBookingStatus::Confirmed)
            ->first(static function (ScrimBooking $b) use ($userId): bool {
                if ((int) $b->booked_by === $userId || (int) ($b->team?->owner_id ?? 0) === $userId) {
                    return true;
                }

                return $b->team?->players?->contains('user_id', $userId) ?? false;
            });

        if ($myBooking === null) {
            return response()->json(['success' => false, 'message' => 'Room credentials are only available to confirmed teams.'], 403);
        }

        $matches = $session->matches->map(static fn ($m) => [
            'id' => $m->id,
            'match_number' => $m->match_number,
            'name' => $m->name,
            'map' => $m->map,
            'scheduled_at' => $m->scheduled_at?->toIso8601String(),
            'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
            'room_published' => $m->hasPublishedRoom(),
            'room_id' => $m->hasPublishedRoom() ? $m->room_id : null,
            'room_password' => $m->hasPublishedRoom() ? $m->room_password : null,
            'room_published_at' => $m->room_published_at?->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $matches,
            'meta' => [
                'team_id' => $myBooking->team_id,
                'team_name' => $myBooking->team?->name,
                'slot' => $myBooking->slot !== null ? (int) $myBooking->slot : null,
            ],
        ]);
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
        $matchesCount = $booking->session?->matches?->count() ?? 0;
        $hasStandings = $isConfirmed && ($booking->session?->standings?->count() ?? 0) > 0;
        $hasPublishedRoom = $isConfirmed && ($booking->session?->matches ?? collect())
            ->contains(static fn ($m): bool => $m->hasPublishedRoom());

        $payload = [
            'id' => $booking->id,
            'reference_code' => $booking->reference_code,
            'status' => $status,
            'slot' => $booking->slot !== null ? (int) $booking->slot : null,
            'rejection_reason' => $booking->rejection_reason,
            'has_standings' => $hasStandings,
            'has_published_room' => $hasPublishedRoom,
            'has_matches' => $isConfirmed && $matchesCount > 0,
            'matches_count' => $matchesCount,
            'created_at' => $booking->created_at?->toIso8601String(),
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
                'ends_at' => $booking->session->ends_at?->toIso8601String(),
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
                    'start_time' => substr((string) $booking->session->slotTemplate->start_time, 0, 5),
                    'end_time' => substr((string) $booking->session->slotTemplate->end_time, 0, 5),
                ] : null,
            ];
        }

        return $payload;
    }
}
