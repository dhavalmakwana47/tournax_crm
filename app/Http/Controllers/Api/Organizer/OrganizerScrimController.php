<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Organizer;

use App\Actions\PointSystem\EnsureGlobalPointSystemsAction;
use App\DTOs\Scrim\ImportScrimTeamsDTO;
use App\DTOs\Tournament\ReviewMatchSubmissionDTO;
use App\DTOs\Tournament\ScanMatchSubmissionOcrDTO;
use App\Enums\MatchSubmissionStatus;
use App\Enums\PollStatus;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\MatchException;
use App\Exceptions\MatchSubmissionException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PointSystemException;
use App\Exceptions\ScrimException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Exceptions\TeamException;
use App\Exceptions\TournamentPollException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Scrim\ImportScrimTeamsPlayersRequest;
use App\Http\Requests\Scrim\StoreScrimSeriesRequest;
use App\Http\Requests\Scrim\UpdateScrimSeriesRequest;
use App\Http\Requests\Tournament\CreateTournamentPollRequest;
use App\Http\Requests\Tournament\ReviewMatchSubmissionRequest;
use App\Http\Requests\Tournament\ScanMatchSubmissionOcrRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollStatusRequest;
use App\Http\Resources\Tournament\ImportTeamsPlayersResultResource;
use App\Http\Resources\Tournament\MatchResultSubmissionResource;
use App\Http\Resources\Tournament\ParseMatchResultsOcrResource;
use App\Http\Resources\Tournament\TournamentPollResource;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\PointSystem;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\ScrimSlotTemplate;
use App\Services\Scrim\ScrimBookingService;
use App\Services\Scrim\ScrimPointSystemService;
use App\Services\Scrim\ScrimResultService;
use App\Services\Scrim\ScrimRosterService;
use App\Services\Scrim\ScrimSeriesService;
use App\Services\Scrim\ScrimSessionMatchService;
use App\Services\Scrim\ScrimSessionScheduler;
use App\Services\Tournament\MatchResultSubmissionService;
use App\Services\Tournament\TeamExcelImportService;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrganizerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimSeriesService $seriesService,
        private readonly ScrimBookingService $bookingService,
        private readonly ScrimSessionMatchService $matchService,
        private readonly ScrimSessionScheduler $scheduler,
        private readonly ScrimRosterService $rosterService,
        private readonly ScrimResultService $resultService,
        private readonly ScrimPointSystemService $scrimPointSystemService,
        private readonly EnsureGlobalPointSystemsAction $ensureGlobalPointSystems,
        private readonly TournamentPollService $pollService,
        private readonly MatchResultSubmissionService $submissionService,
        private readonly TeamExcelImportService $importService,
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
                'point_systems' => $this->selectablePointSystemsPayload(),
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

        $series->loadMissing(['pointSystem.rules', 'customPointSystems.rules', 'game', 'slotTemplates']);

        $sessions = ScrimSession::with([
            'slotTemplate',
            'pointSystem.rules',
            'series.pointSystem.rules',
            'bookings.team.players',
            'matches.teams.players',
            'matches.submissions',
            'standings.team',
        ])
            ->where('scrim_series_id', $series->id)
            ->when($date, fn ($q) => $q->whereDate('session_date', $date))
            ->orderBy('starts_at')
            ->get();

        $pendingRequests = ScrimBooking::query()
            ->with([
                'team.players',
                'booker:id,name,username,email',
                'session.slotTemplate',
            ])
            ->whereIn('status', [
                ScrimBookingStatus::Pending->value,
                ScrimBookingStatus::Waitlisted->value,
                ScrimBookingStatus::Rejected->value,
            ])
            ->whereHas('session', fn ($q) => $q->where('scrim_series_id', $series->id))
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'waitlisted' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->orderByDesc('reviewed_at')
            ->orderByDesc('created_at')
            ->limit(150)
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
                'point_systems' => $this->selectablePointSystemsPayload($series),
                'pending_requests' => $pendingRequests
                    ->map(fn (ScrimBooking $b) => $this->pendingRequestPayload($b))
                    ->values()
                    ->all(),
                'pending_requests_count' => $pendingRequests
                    ->filter(static fn (ScrimBooking $b) => $b->status === ScrimBookingStatus::Pending)
                    ->count(),
                'polls' => $this->pollService->listForOrganizerScrim($series),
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

    public function seriesStandings(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );
        $period = is_string($request->input('period')) ? $request->input('period') : 'all';
        $from = is_string($request->input('from')) ? $request->input('from') : null;
        $to = is_string($request->input('to')) ? $request->input('to') : null;

        return response()->json([
            'success' => true,
            'data' => $this->resultService->getCumulativeStandingsPayload($series, $period, $from, $to),
        ]);
    }

    public function storePointSystem(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'kill_point' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.placement' => ['required', 'integer', 'min:1'],
            'rules.*.placement_points' => ['required', 'numeric', 'min:0'],
            'assign_to' => ['nullable', Rule::in(['series', 'session', 'both', 'none'])],
            'session_id' => ['nullable', 'integer', 'exists:scrim_sessions,id'],
        ]);

        try {
            $pointSystem = $this->scrimPointSystemService->create($series, $data);
        } catch (PlanQuotaException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        } catch (ScrimException|PointSystemException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Point system '{$pointSystem->name}' saved.",
            'data' => $this->pointSystemPayload($pointSystem),
        ], 201);
    }

    public function updatePointSystem(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        $data = $request->validate([
            'point_system_id' => ['required', 'integer', 'exists:point_systems,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:50'],
            'kill_point' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'rules' => ['required', 'array', 'min:1'],
            'rules.*.placement' => ['required', 'integer', 'min:1'],
            'rules.*.placement_points' => ['required', 'numeric', 'min:0'],
        ]);

        $pointSystem = PointSystem::findOrFail((int) $data['point_system_id']);
        unset($data['point_system_id']);

        try {
            $updated = $this->scrimPointSystemService->update($series, $pointSystem, $data);
        } catch (PlanQuotaException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        } catch (ScrimException|PointSystemException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Point system '{$updated->name}' updated.",
            'data' => $this->pointSystemPayload($updated),
        ]);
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

    public function storeSession(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'slot_template_id' => ['required', 'integer', 'exists:scrim_slot_templates,id'],
        ]);

        $slot = ScrimSlotTemplate::query()
            ->where('scrim_series_id', $series->id)
            ->findOrFail((int) $data['slot_template_id']);

        try {
            $session = $this->scheduler->createSessionForDate($series, $slot, $data['session_date']);
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Slot added for {$data['session_date']}.",
            'data' => $this->sessionPayload($session),
        ], 201);
    }

    public function storeCustomSession(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'capacity' => ['nullable', 'integer', 'min:2', 'max:128'],
        ]);

        try {
            $session = $this->scheduler->createCustomSession($series, $data['session_date'], [
                'label' => $data['label'] ?? null,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => $data['capacity'] ?? null,
            ]);
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Custom slot added for {$data['session_date']}.",
            'data' => $this->sessionPayload($session),
        ], 201);
    }

    public function updateSession(Request $request): JsonResponse
    {
        $session = ScrimSession::with(['series', 'slotTemplate'])->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:80'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'capacity' => ['nullable', 'integer', 'min:2', 'max:128'],
            'booking_opens_at' => ['nullable', 'date'],
            'booking_closes_at' => ['nullable', 'date', 'after:booking_opens_at'],
            'reopen_booking' => ['nullable', 'boolean'],
        ]);

        try {
            $updated = $this->scheduler->updateSession($session, [
                'session_date' => $data['session_date'],
                'label' => $data['label'] ?? null,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => array_key_exists('capacity', $data) ? $data['capacity'] : null,
                'booking_opens_at' => $data['booking_opens_at'] ?? null,
                'booking_closes_at' => $data['booking_closes_at'] ?? null,
                'reopen_booking' => (bool) ($data['reopen_booking'] ?? false),
            ]);
        } catch (PlanQuotaException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'upgrade_required' => true,
            ], 403);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Slot updated.',
            'data' => $this->sessionPayload($updated),
        ]);
    }

    public function destroySession(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        try {
            $this->matchService->deleteSession($session);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'message' => 'Slot deleted.']);
    }

    public function updateSessionPointSystem(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        if (in_array($session->status, [
            ScrimSessionStatus::Completed,
            ScrimSessionStatus::Cancelled,
        ], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change point system on a completed or cancelled slot.',
            ], 422);
        }

        $data = $request->validate([
            'points_system_id' => ['nullable', 'integer', 'exists:point_systems,id'],
        ]);

        $session->update([
            'points_system_id' => $data['points_system_id'] ?? null,
        ]);

        $label = $session->points_system_id
            ? 'Slot point system updated.'
            : 'Slot will use the series / default point system.';

        return response()->json([
            'success' => true,
            'message' => $label,
            'data' => $this->sessionPayload($session->fresh()),
        ]);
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
            'players' => ['nullable', 'array'],
            'players.*.name' => ['required_with:players', 'string', 'max:20'],
            'players.*.game_uid' => ['nullable', 'string', 'regex:/^\d{2,18}$/'],
            'players.*.role' => ['nullable', 'string', Rule::in(['fragger', 'support', 'igl', 'sniper', 'scout'])],
            'players.*.country' => ['nullable', 'string', 'max:3'],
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

        try {
            $this->matchService->unlockSession($session);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Slot unlocked and reopened for bookings.',
            'data' => $this->sessionPayload($session->fresh()),
        ]);
    }

    public function createSessionMatch(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'map' => ['nullable', 'string', 'max:255'],
            'match_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        try {
            $match = $this->matchService->createManualMatch($session, $data);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Match '{$match->name}' added to slot.",
            'data' => $this->matchPayload($match),
        ], 201);
    }

    public function generateMatches(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'count' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        try {
            $result = $this->matchService->createMatchShells(
                $session,
                isset($data['count']) ? (int) $data['count'] : null,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "{$result['created']} match shell(s) created.",
            'data' => $result,
        ], 201);
    }

    public function destroyMatch(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['required', 'integer', 'exists:matches,id'],
        ]);

        $match = GameMatch::findOrFail((int) $data['match_id']);

        try {
            $this->matchService->deleteMatch($session, $match);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'message' => 'Match deleted.']);
    }

    public function updateSessionSlots(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.team_id' => ['required', 'integer', 'exists:teams,id'],
            'slots.*.slot' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $this->matchService->updateSessionSlots($session, $data['slots']);
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'message' => 'Slot lineup saved.']);
    }

    public function importMatchTeams(Request $request): JsonResponse
    {
        $session = ScrimSession::with('series')->findOrFail((int) $request->input('session_id'));
        $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'shuffle' => ['sometimes', 'boolean'],
        ]);

        $match = GameMatch::findOrFail((int) $data['match_id']);

        try {
            $result = $this->matchService->importConfirmedTeamsIntoMatch(
                $session,
                $match,
                (bool) ($data['shuffle'] ?? false),
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        $message = $result['imported'] > 0
            ? "{$result['imported']} squad(s) imported into match with slots!"
            : 'All confirmed squads are already in this match.';

        return response()->json(['success' => true, 'message' => $message, 'data' => $result]);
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
            'message' => 'Room credentials updated.',
            'data' => [
                'match_id' => $match->id,
                'room_id' => $match->room_id,
                'room_published_at' => $match->room_published_at?->toIso8601String(),
            ],
        ]);
    }

    public function storePlayer(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);

        $data = $request->validate([
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'name' => ['required', 'string', 'max:20'],
            'game_uid' => ['nullable', 'string', 'regex:/^\d{2,18}$/'],
            'role' => ['nullable', 'string', Rule::in(['fragger', 'support', 'igl', 'sniper', 'scout'])],
            'country' => ['nullable', 'string', 'max:3'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $player = $this->rosterService->addPlayer(
                $seriesId,
                (int) $data['team_id'],
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Player '{$player->name}' added to squad.",
            'data' => [
                'id' => $player->id,
                'name' => $player->name,
                'game_uid' => $player->game_uid,
                'role' => $player->role instanceof \BackedEnum ? $player->role->value : $player->role,
                'country' => $player->country,
                'user_id' => $player->user_id,
            ],
        ], 201);
    }

    public function updatePlayer(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);

        $data = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id'],
            'name' => ['required', 'string', 'max:20'],
            'game_uid' => ['nullable', 'string', 'regex:/^\d{2,18}$/'],
            'role' => ['nullable', 'string', Rule::in(['fragger', 'support', 'igl', 'sniper', 'scout'])],
            'country' => ['nullable', 'string', 'max:3'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $player = $this->rosterService->updatePlayer(
                $seriesId,
                (int) $data['player_id'],
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'success' => true,
            'message' => "Player '{$player->name}' updated.",
            'data' => [
                'id' => $player->id,
                'name' => $player->name,
                'game_uid' => $player->game_uid,
                'role' => $player->role instanceof \BackedEnum ? $player->role->value : $player->role,
                'country' => $player->country,
                'user_id' => $player->user_id,
            ],
        ]);
    }

    public function destroyPlayer(Request $request): JsonResponse
    {
        $seriesId = (int) $request->input('scrim_series_id', $request->input('id'));
        $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);

        $data = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id'],
        ]);

        try {
            $this->rosterService->removePlayer(
                $seriesId,
                (int) $data['player_id'],
                (int) $request->user()->id,
            );
        } catch (ScrimException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'message' => 'Player removed from squad.']);
    }

    public function approveAllBookings(Request $request): JsonResponse
    {
        $organizerId = (int) $request->user()->id;
        $sessionId = $request->input('session_id');
        $seriesId = $request->input('scrim_series_id');

        if ($sessionId) {
            $session = ScrimSession::with('series')->findOrFail((int) $sessionId);
            $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, $organizerId);
            $bookings = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Pending->value)
                ->orderBy('created_at')
                ->get();
        } else {
            $series = $this->seriesService->findOwnedOrFail((int) $seriesId, $organizerId);
            $bookings = ScrimBooking::query()
                ->whereHas('session', fn ($q) => $q->where('scrim_series_id', $series->id))
                ->where('status', ScrimBookingStatus::Pending->value)
                ->orderBy('created_at')
                ->get();
        }

        $approved = 0;
        $skipped = 0;
        $errors = [];

        foreach ($bookings as $booking) {
            try {
                $this->bookingService->approve($booking, $organizerId);
                $approved++;
            } catch (ScrimException $e) {
                $skipped++;
                $errors[] = $e->getMessage();
            }
        }

        return response()->json([
            'success' => true,
            'message' => $approved > 0
                ? "Approved {$approved} pending booking(s)" . ($skipped > 0 ? " ({$skipped} skipped)." : '.')
                : ($skipped > 0 ? "Could not approve bookings ({$skipped} skipped: " . ($errors[0] ?? 'capacity full') . ').' : 'No pending bookings to approve.'),
            'data' => [
                'approved' => $approved,
                'skipped' => $skipped,
            ],
        ]);
    }

    // ── Match Proof Submissions & OCR ──

    public function matchProofs(Request $request): JsonResponse
    {
        $matchId = (int) $request->input('match_id');
        $match = GameMatch::findOrFail($matchId);
        if ($match->scrim_session_id !== null) {
            $session = ScrimSession::findOrFail((int) $match->scrim_session_id);
            $this->seriesService->findOwnedOrFail((int) $session->scrim_series_id, (int) $request->user()->id);
        }

        try {
            $data = $this->submissionService->getOrganizerProofListData($matchId, (int) $request->user()->id);
        } catch (MatchSubmissionException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function reviewMatchProof(ReviewMatchSubmissionRequest $request): JsonResponse
    {
        $submissionId = (int) $request->input('submission_id');
        $dto = ReviewMatchSubmissionDTO::fromRequest(
            $request->validated(),
            $submissionId,
            (int) $request->user()->id,
        );

        try {
            $updated = $this->submissionService->reviewSubmission($dto);
        } catch (MatchSubmissionException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return (new MatchResultSubmissionResource($updated))
            ->additional([
                'success' => true,
                'message' => 'Submission review status updated.',
            ])
            ->response();
    }

    public function ocrParseMatchProof(ScanMatchSubmissionOcrRequest $request): JsonResponse
    {
        $submissionId = (int) $request->input('submission_id');
        $dto = ScanMatchSubmissionOcrDTO::fromRequest(
            $request->validated(),
            $submissionId,
            (int) $request->user()->id,
        );

        try {
            $result = $this->submissionService->scanSubmissionWithOcr($dto);
        } catch (MatchSubmissionException|MatchException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }

        return (new ParseMatchResultsOcrResource($result))
            ->additional(['success' => true])
            ->response();
    }

    // ── Scrim Polls ──

    public function listPolls(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        return response()->json([
            'success' => true,
            'data' => $this->pollService->listForOrganizerScrim($series),
        ]);
    }

    public function storePoll(CreateTournamentPollRequest $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );

        try {
            $poll = $this->pollService->createScrimPoll($series, $request->toDTO());
        } catch (TournamentPollException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Poll created successfully.',
            'data' => (new TournamentPollResource($poll))->resolve(),
        ], 201);
    }

    public function updatePoll(UpdateTournamentPollRequest $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );
        $pollId = (int) $request->input('poll_id');

        try {
            $updated = $this->pollService->updateScrimPoll($series, $pollId, $request->toUpdateDTO());
        } catch (TournamentPollException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $status);
        }

        return response()->json([
            'success' => true,
            'message' => 'Poll updated successfully.',
            'data' => (new TournamentPollResource($updated))->resolve(),
        ]);
    }

    public function togglePollStatus(UpdateTournamentPollStatusRequest $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );
        $pollId = (int) $request->input('poll_id');
        $status = PollStatus::from((string) $request->validated('status'));

        try {
            $updated = $this->pollService->toggleScrimStatus($series, $pollId, $status, (int) $request->user()->id);
        } catch (TournamentPollException $e) {
            $statusCode = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => $status === PollStatus::Active ? 'Poll reopened.' : 'Poll closed.',
            'data' => (new TournamentPollResource($updated))->resolve(),
        ]);
    }

    public function destroyPoll(Request $request): JsonResponse
    {
        $series = $this->seriesService->findOwnedOrFail(
            (int) $request->input('scrim_series_id', $request->input('id')),
            (int) $request->user()->id,
        );
        $pollId = (int) $request->input('poll_id');

        try {
            $this->pollService->deleteScrimPoll($series, $pollId, (int) $request->user()->id);
        } catch (TournamentPollException $e) {
            $statusCode = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['success' => false, 'message' => $e->getMessage()], $statusCode);
        }

        return response()->json(['success' => true, 'message' => 'Poll deleted.']);
    }

    // ── CSV / Excel Team Import & Export ──

    public function teamImportTemplate(Request $request, int $scrim): BinaryFileResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);
        $path = $this->importService->generateScrimSampleWorkbook($series);

        return response()
            ->download($path, "tournax-scrim-squads-template-{$series->id}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function teamExport(Request $request, int $session): BinaryFileResponse
    {
        $scrimSession = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $scrimSession->scrim_series_id, (int) $request->user()->id);
        $path = $this->importService->exportScrimSessionWorkbook($scrimSession);

        return response()
            ->download($path, "tournax-scrim-slot-{$scrimSession->id}-squads.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function teamImport(ImportScrimTeamsPlayersRequest $request, int $session): JsonResponse
    {
        $scrimSession = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $scrimSession->scrim_series_id, (int) $request->user()->id);

        $dto = ImportScrimTeamsDTO::fromRequest(
            $request->validated(),
            $request->file('file'),
            (int) $scrimSession->scrim_series_id,
            $scrimSession->id,
            (int) $request->user()->id,
        );

        try {
            $summary = $this->importService->importForScrimSession($dto);
        } catch (SpreadsheetImportValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'import_report' => $e->report,
            ], 422);
        } catch (ScrimException|TeamException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $skippedSuffix = $summary['teams_skipped'] > 0
            ? " ({$summary['teams_skipped']} existing squad(s) skipped)"
            : '';

        return (new ImportTeamsPlayersResultResource($summary))
            ->additional([
                'success' => true,
                'message' => "Imported {$summary['teams_created']} squad(s) and {$summary['players_created']} player(s){$skippedSuffix}.",
                'import_report' => $summary['report'] ?? null,
            ])
            ->response();
    }

    /**
     * @return array<string, mixed>
     */
    private function seriesPayload(ScrimSeries $series): array
    {
        $series->loadMissing(['game', 'slotTemplates', 'pointSystem.rules']);

        return [
            'id' => $series->id,
            'name' => $series->name,
            'slug' => $series->slug,
            'description' => $series->description,
            'whatsapp_number' => $series->whatsapp_number,
            'mode' => $series->mode instanceof \BackedEnum ? $series->mode->value : $series->mode,
            'status' => $series->status instanceof \BackedEnum ? $series->status->value : $series->status,
            'start_date' => $series->start_date?->toDateString(),
            'end_date' => $series->end_date?->toDateString(),
            'days_of_week' => $series->days_of_week,
            'matches_per_session' => $series->matches_per_session,
            'max_teams_per_slot' => $series->max_teams_per_slot,
            'max_players_per_team' => $series->max_players_per_team,
            'points_system_id' => $series->points_system_id,
            'point_system' => $series->pointSystem ? $this->pointSystemPayload($series->pointSystem) : null,
            'auto_confirm_bookings' => (bool) $series->auto_confirm_bookings,
            'booking_opens_hours_before' => $series->booking_opens_hours_before,
            'booking_closes_minutes_before' => $series->booking_closes_minutes_before,
            'game_id' => $series->game_id,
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
        $session->loadMissing([
            'slotTemplate',
            'pointSystem.rules',
            'series.pointSystem.rules',
            'bookings.team.players',
            'matches.teams.players',
            'standings.team',
        ]);

        $effective = $this->resultService->resolveEffectivePointSystemForSession($session);
        $effectivePs = $effective['point_system'];

        $publicLeaderboardUrl = ($session->series && ! empty($session->series->slug))
            ? url("/scrims/{$session->series->slug}/slots/{$session->id}/leaderboard")
            : null;

        return [
            'id' => $session->id,
            'session_date' => $session->session_date?->toDateString(),
            'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
            'starts_at' => $session->starts_at?->toIso8601String(),
            'ends_at' => $session->ends_at?->toIso8601String(),
            'booking_opens_at' => $session->booking_opens_at?->toIso8601String(),
            'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
            'public_leaderboard_url' => $publicLeaderboardUrl,
            'points_system_id' => $session->points_system_id,
            'point_system' => $session->pointSystem ? $this->pointSystemPayload($session->pointSystem) : null,
            'effective_point_system' => $effectivePs ? $this->pointSystemPayload($effectivePs) : null,
            'point_system_source' => $effective['source'],
            'slot' => $session->slotTemplate ? [
                'id' => $session->slotTemplate->id,
                'label' => $session->slotTemplate->displayLabel(),
                'start_time' => substr((string) $session->slotTemplate->start_time, 0, 5),
                'end_time' => substr((string) $session->slotTemplate->end_time, 0, 5),
                'capacity' => $session->slotTemplate->resolvedCapacity(),
                'capacity_raw' => $session->slotTemplate->capacity,
                'is_active' => (bool) $session->slotTemplate->is_active,
            ] : null,
            'bookings' => $session->bookings->map(fn ($b) => $this->bookingPayload($b))->values()->all(),
            'matches' => $session->matches->map(fn ($m) => $this->matchPayload($m))->values()->all(),
            'standings' => $session->standings->map(static fn ($row) => [
                'rank' => $row->rank,
                'points' => $row->points,
                'kills' => $row->kills,
                'wins' => $row->wins,
                'matches' => $row->matches ?? 0,
                'placement_points' => $row->placement_points ?? 0,
                'kill_points' => $row->kill_points ?? 0,
                'team' => $row->team ? [
                    'id' => $row->team->id,
                    'name' => $row->team->name,
                    'short_name' => $row->team->short_name,
                ] : null,
            ])->values()->all(),
            'pending_count' => $session->bookings->where('status', ScrimBookingStatus::Pending)->count(),
            'waitlisted_count' => $session->bookings->where('status', ScrimBookingStatus::Waitlisted)->count(),
            'confirmed_count' => $session->bookings->where('status', ScrimBookingStatus::Confirmed)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function matchPayload(GameMatch $m): array
    {
        $submissionsLoaded = $m->relationLoaded('submissions');
        $pendingProofsCount = $submissionsLoaded
            ? $m->submissions->filter(static fn ($s) => ($s->status instanceof \BackedEnum ? $s->status->value : $s->status) === MatchSubmissionStatus::Pending->value)->count()
            : 0;

        return [
            'id' => $m->id,
            'match_number' => $m->match_number,
            'name' => $m->name,
            'map' => $m->map,
            'scheduled_at' => $m->scheduled_at?->format('Y-m-d\TH:i'),
            'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
            'room_published' => $m->hasPublishedRoom(),
            'room_id' => $m->room_id,
            'room_password' => $m->room_password,
            'submissions_count' => $submissionsLoaded ? $m->submissions->count() : 0,
            'pending_proofs_count' => $pendingProofsCount,
            'teams' => $m->relationLoaded('teams')
                ? $m->teams->map(static fn ($t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'short_name' => $t->short_name,
                    'slot' => $t->pivot?->slot,
                ])->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pendingRequestPayload(ScrimBooking $booking): array
    {
        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : (string) $booking->status;

        return [
            'id' => $booking->id,
            'reference_code' => $booking->reference_code,
            'status' => $status,
            'rejection_reason' => $booking->rejection_reason,
            'created_at' => $booking->created_at?->toIso8601String(),
            'reviewed_at' => $booking->reviewed_at?->toIso8601String(),
            'booker' => $booking->booker ? [
                'id' => $booking->booker->id,
                'name' => $booking->booker->name,
                'username' => $booking->booker->username,
                'email' => $booking->booker->email,
            ] : null,
            'session' => $booking->session ? [
                'id' => $booking->session->id,
                'session_date' => $booking->session->session_date?->toDateString(),
                'status' => $booking->session->status instanceof \BackedEnum
                    ? $booking->session->status->value
                    : $booking->session->status,
                'slot_label' => $booking->session->slotTemplate?->displayLabel(),
                'starts_at' => \App\Support\TimeDisplay::time($booking->session->starts_at),
                'ends_at' => \App\Support\TimeDisplay::time($booking->session->ends_at),
            ] : null,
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
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingPayload(ScrimBooking $booking): array
    {
        $booking->loadMissing('team.players');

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
                'players' => $booking->team->players->map(static fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'game_uid' => $p->game_uid,
                    'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                    'country' => $p->country,
                    'user_id' => $p->user_id,
                ])->values()->all(),
            ] : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function selectablePointSystemsPayload(?ScrimSeries $series = null): array
    {
        $systems = [];
        $seen = [];

        $push = function (?PointSystem $ps) use (&$systems, &$seen): void {
            if ($ps === null) {
                return;
            }
            $id = (int) $ps->id;
            if (isset($seen[$id])) {
                return;
            }
            $seen[$id] = true;
            $systems[] = $this->pointSystemPayload($ps->loadMissing('rules'));
        };

        foreach ($this->ensureGlobalPointSystems->handle() as $ps) {
            $push($ps);
        }

        if ($series !== null) {
            $series->loadMissing(['pointSystem.rules', 'customPointSystems.rules']);
            $push($series->pointSystem);

            foreach ($series->customPointSystems as $custom) {
                $push($custom);
            }

            $sessionSystems = ScrimSession::query()
                ->where('scrim_series_id', $series->id)
                ->whereNotNull('points_system_id')
                ->with('pointSystem.rules')
                ->get();

            foreach ($sessionSystems as $session) {
                $push($session->pointSystem);
            }
        }

        return $systems;
    }

    /**
     * @return array<string, mixed>
     */
    private function pointSystemPayload(PointSystem $pointSystem): array
    {
        $pointSystem->loadMissing('rules');

        return [
            'id' => $pointSystem->id,
            'name' => $pointSystem->name,
            'code' => $pointSystem->code,
            'description' => $pointSystem->description,
            'kill_point' => $pointSystem->kill_point,
            'status' => (bool) $pointSystem->status,
            'is_default' => (bool) $pointSystem->is_default,
            'scrim_series_id' => $pointSystem->scrim_series_id,
            'is_custom' => $pointSystem->scrim_series_id !== null,
            'rules' => $pointSystem->rules->map(static fn ($rule) => [
                'id' => $rule->id,
                'placement' => $rule->placement,
                'placement_points' => $rule->placement_points,
            ])->values()->all(),
        ];
    }
}
