<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\PointSystem\EnsureGlobalPointSystemsAction;
use App\Enums\MatchSubmissionStatus;
use App\Enums\ScrimBookingStatus;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PointSystemException;
use App\Exceptions\ScrimException;
use App\Http\Requests\Scrim\StoreScrimSeriesRequest;
use App\Http\Requests\Scrim\UpdateScrimSeriesRequest;
use App\Models\GameMatch;
use App\Models\PointSystem;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Services\Scrim\ScrimBookingService;
use App\Services\Scrim\ScrimPointSystemService;
use App\Services\Scrim\ScrimResultService;
use App\Services\Scrim\ScrimRosterService;
use App\Services\Scrim\ScrimSessionMatchService;
use App\Services\Scrim\ScrimSessionScheduler;
use App\Services\Scrim\ScrimSeriesService;
use App\Services\PlanQuotaService;
use App\Services\TournamentPollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerScrimController extends Controller
{
    public function __construct(
        private readonly ScrimSeriesService $seriesService,
        private readonly ScrimBookingService $bookingService,
        private readonly ScrimSessionMatchService $matchService,
        private readonly ScrimSessionScheduler $scheduler,
        private readonly ScrimRosterService $rosterService,
        private readonly ScrimResultService $resultService,
        private readonly GameRepositoryInterface $gameRepository,
        private readonly PointSystemRepositoryInterface $pointSystemRepository,
        private readonly EnsureGlobalPointSystemsAction $ensureGlobalPointSystems,
        private readonly ScrimPointSystemService $scrimPointSystemService,
        private readonly ?TournamentPollService $pollService = null,
        private readonly ?PlanQuotaService $planQuotaService = null,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $userId = (int) $request->user()->id;
        $status = $request->string('status')->toString() ?: 'all';

        return Inertia::render('Organizer/Scrims/Index', [
            'series' => $this->seriesService->listForOrganizer($userId, $status),
            'statusCounts' => $this->seriesService->statusCounts($userId),
            'filters' => ['status' => $status],
        ]);
    }

    public function create(): InertiaResponse
    {
        return Inertia::render('Organizer/Scrims/Create', [
            'games' => $this->gameRepository->allActive()
                ->map(static fn ($g): array => ['id' => $g->id, 'name' => $g->name])
                ->values()
                ->all(),
            'pointSystems' => $this->serializeSelectablePointSystems(),
        ]);
    }

    public function store(StoreScrimSeriesRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slots = $data['slots'] ?? [];
        unset($data['slots'], $data['activate']);

        try {
            $series = $this->seriesService->create((int) $request->user()->id, $data, $slots);
            if ($request->boolean('activate')) {
                $series = $this->seriesService->activate($series);
            }
        } catch (PlanQuotaException|ScrimException $e) {
            return back()->withInput()->with('error', $e->getMessage())
                ->with('upgrade_required', $e instanceof PlanQuotaException);
        }

        return redirect()
            ->route('organizer.scrims.show', $series->id)
            ->with('success', "Scrim series '{$series->name}' created.");
    }

    public function show(Request $request, int $scrim): InertiaResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $standingsPeriod = $request->string('standings_period')->toString() ?: 'all';
        $standingsFrom = $request->string('standings_from')->toString() ?: null;
        $standingsTo = $request->string('standings_to')->toString() ?: null;

        $series->loadMissing(['pointSystem.rules', 'customPointSystems.rules', 'game', 'slotTemplates']);

        $sessions = ScrimSession::query()
            ->with([
                'slotTemplate',
                'pointSystem.rules',
                'series.pointSystem.rules',
                'bookings.team.players',
                'matches.teams.players',
                'matches.results.team',
                'matches.playerResults.player',
                'matches.submissions' => fn ($s) => $s->with([
                    'team:id,name,short_name',
                    'submittedBy:id,name,username,avatar',
                    'reviewer:id,name',
                ])->orderByDesc('created_at'),
                'standings.team',
            ])
            ->withCount([
                'bookings as pending_count' => fn ($q) => $q->where('status', ScrimBookingStatus::Pending->value),
                'bookings as waitlisted_count' => fn ($q) => $q->where('status', ScrimBookingStatus::Waitlisted->value),
                'bookings as confirmed_count' => fn ($q) => $q->where('status', ScrimBookingStatus::Confirmed->value),
            ])
            ->where('scrim_series_id', $series->id)
            ->whereDate('session_date', $date)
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

        $maxSlotDaysAhead = $this->planQuotaService
            ? $this->planQuotaService->getOrganizerPlanSummary((int) $request->user()->id)->maxScrimSlotDaysAhead
            : null;

        return Inertia::render('Organizer/Scrims/Show', [
            'series' => $this->serializeSeries($series),
            'sessions' => $sessions->map(fn (ScrimSession $s) => $this->serializeSession($s))->values()->all(),
            'pendingRequests' => $pendingRequests
                ->map(fn (ScrimBooking $b) => $this->serializePendingRequest($b))
                ->values()
                ->all(),
            'pendingRequestsCount' => $pendingRequests
                ->filter(static fn (ScrimBooking $b) => $b->status === ScrimBookingStatus::Pending)
                ->count(),
            'filters' => ['date' => $date],
            'games' => $this->gameRepository->allActive()
                ->map(static fn ($g): array => ['id' => $g->id, 'name' => $g->name])
                ->values()
                ->all(),
            'pointSystems' => $this->serializeSelectablePointSystems($series),
            'teams' => $this->serializeSeriesTeams($sessions),
            'seriesStandings' => $this->resultService->getCumulativeStandingsPayload(
                $series,
                $standingsPeriod,
                $standingsFrom,
                $standingsTo,
            ),
            'polls' => $this->pollService ? $this->pollService->listForOrganizerScrim($series) : [],
            'maxScrimSlotDaysAhead' => $maxSlotDaysAhead,
            'maxScrimSlotDate' => $maxSlotDaysAhead !== null
                ? now()->startOfDay()->addDays(max(1, $maxSlotDaysAhead))->toDateString()
                : null,
            'initialTab' => $request->string('tab')->toString() ?: 'overview',
        ]);
    }

    public function update(UpdateScrimSeriesRequest $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);
        $data = $request->validated();
        $slots = $data['slots'] ?? null;
        unset($data['slots']);

        try {
            $this->seriesService->update($series, $data, $slots);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Scrim series updated.');
    }

    public function activate(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

        try {
            $this->seriesService->activate($series);
        } catch (PlanQuotaException|ScrimException $e) {
            return back()->with('error', $e->getMessage())
                ->with('upgrade_required', $e instanceof PlanQuotaException);
        }

        return back()->with('success', 'Scrim series activated. Upcoming lobbies generated.');
    }

    public function pause(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

        try {
            $this->seriesService->pause($series);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Scrim series paused.');
    }

    public function close(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);
        $this->seriesService->close($series);

        return back()->with('success', 'Scrim series closed.');
    }

    public function generateSessions(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);
        $days = max(1, min(60, (int) $request->input('days', 14)));
        $maxAllowed = $this->planQuotaService
            ? $this->planQuotaService->getOrganizerPlanSummary((int) $request->user()->id)->maxScrimSlotDaysAhead
            : null;
        $created = $this->scheduler->generateForSeries($series, $days);

        $suffix = ($maxAllowed !== null && $days > $maxAllowed)
            ? " (plan limit: up to {$maxAllowed} day(s) ahead)."
            : '.';

        return back()->with('success', "Generated {$created} lobby(ies){$suffix}");
    }

    public function storeSession(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'slot_template_id' => ['required', 'integer', 'exists:scrim_slot_templates,id'],
        ]);

        $slot = \App\Models\ScrimSlotTemplate::query()
            ->where('scrim_series_id', $series->id)
            ->findOrFail((int) $data['slot_template_id']);

        try {
            $session = $this->scheduler->createSessionForDate($series, $slot, $data['session_date']);
        } catch (PlanQuotaException|ScrimException $e) {
            return back()->with('error', $e->getMessage())
                ->with('upgrade_required', $e instanceof PlanQuotaException);
        }

        return redirect()
            ->route('organizer.scrims.show', [
                'scrim' => $series->id,
                'date' => $session->session_date?->toDateString() ?? $data['session_date'],
                'tab' => 'sessions',
            ])
            ->with('success', 'Lobby added for '.$data['session_date'].'.');
    }

    public function storeCustomSession(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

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
        } catch (PlanQuotaException|ScrimException $e) {
            return back()->with('error', $e->getMessage())
                ->with('upgrade_required', $e instanceof PlanQuotaException);
        }

        return redirect()
            ->route('organizer.scrims.show', [
                'scrim' => $series->id,
                'date' => $session->session_date?->toDateString() ?? $data['session_date'],
                'tab' => 'sessions',
            ])
            ->with('success', 'Custom lobby added for '.$data['session_date'].'.');
    }

    public function registerTeam(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'name' => ['required_without:team_id', 'nullable', 'string', 'max:40'],
            'short_name' => ['nullable', 'string', 'max:6'],
            'country' => ['nullable', 'string', 'max:4'],
        ]);

        try {
            $booking = $this->bookingService->registerManually(
                (int) $item->id,
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        $teamName = $booking->team?->name ?? 'Team';

        return back()->with('success', "Team '{$teamName}' registered for this lobby.");
    }

    public function storePlayer(Request $request, int $scrim): RedirectResponse
    {
        $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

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
                $scrim,
                (int) $data['team_id'],
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Player '{$player->name}' added to squad.");
    }

    public function updatePlayer(Request $request, int $scrim): RedirectResponse
    {
        $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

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
                $scrim,
                (int) $data['player_id'],
                (int) $request->user()->id,
                $data,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Player '{$player->name}' updated.");
    }

    public function destroyPlayer(Request $request, int $scrim): RedirectResponse
    {
        $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

        $data = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id'],
        ]);

        try {
            $this->rosterService->removePlayer(
                $scrim,
                (int) $data['player_id'],
                (int) $request->user()->id,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Player removed from squad.');
    }

    public function approveBooking(Request $request, int $booking): RedirectResponse
    {
        $item = ScrimBooking::with('session.series')->findOrFail($booking);
        $this->seriesService->findOwnedOrFail((int) $item->session->scrim_series_id, (int) $request->user()->id);

        try {
            $this->bookingService->approve($item, (int) $request->user()->id);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking confirmed.');
    }

    public function rejectBooking(Request $request, int $booking): RedirectResponse
    {
        $item = ScrimBooking::with('session.series')->findOrFail($booking);
        $this->seriesService->findOwnedOrFail((int) $item->session->scrim_series_id, (int) $request->user()->id);

        try {
            $this->bookingService->reject($item, (int) $request->user()->id, $request->input('reason'));
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking rejected.');
    }

    public function lockSession(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        try {
            $this->matchService->lockAndCreateMatches($item);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lobby locked and matches created.');
    }

    public function unlockSession(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        try {
            $this->matchService->unlockSession($item);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lobby unlocked — bookings are open again.');
    }

    public function updateSession(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with(['series', 'slotTemplate'])->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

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
            $updated = $this->scheduler->updateSession($item, [
                'session_date' => $data['session_date'],
                'label' => $data['label'] ?? null,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'capacity' => array_key_exists('capacity', $data) ? $data['capacity'] : null,
                'booking_opens_at' => $data['booking_opens_at'] ?? null,
                'booking_closes_at' => $data['booking_closes_at'] ?? null,
                'reopen_booking' => (bool) ($data['reopen_booking'] ?? false),
            ]);
        } catch (PlanQuotaException|ScrimException $e) {
            return back()->with('error', $e->getMessage())
                ->with('upgrade_required', $e instanceof PlanQuotaException);
        }

        return redirect()
            ->route('organizer.scrims.show', [
                'scrim' => (int) $updated->scrim_series_id,
                'date' => $updated->session_date?->toDateString() ?? $data['session_date'],
                'tab' => 'sessions',
            ])
            ->with('success', 'Lobby updated.');
    }

    public function destroySession(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $seriesId = (int) $item->scrim_series_id;
        $date = $item->session_date?->toDateString();
        $this->seriesService->findOwnedOrFail($seriesId, (int) $request->user()->id);

        try {
            $this->matchService->deleteSession($item);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('organizer.scrims.show', array_filter([
                'scrim' => $seriesId,
                'date' => $date,
                'tab' => 'sessions',
            ]))
            ->with('success', 'Lobby deleted.');
    }

    public function updateSessionPointSystem(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        if (in_array($item->status, [
            \App\Enums\ScrimSessionStatus::Completed,
            \App\Enums\ScrimSessionStatus::Cancelled,
        ], true)) {
            return back()->with('error', 'Cannot change point system on a completed or cancelled lobby.');
        }

        $data = $request->validate([
            'points_system_id' => ['nullable', 'integer', 'exists:point_systems,id'],
        ]);

        $item->update([
            'points_system_id' => $data['points_system_id'] ?? null,
        ]);

        $label = $item->points_system_id
            ? 'Session point system updated.'
            : 'Session will use the series / default point system.';

        return back()->with('success', $label);
    }

    public function storePointSystem(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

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
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (ScrimException|PointSystemException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Point system '{$pointSystem->name}' saved.");
    }

    public function updatePointSystem(Request $request, int $scrim): RedirectResponse
    {
        $series = $this->seriesService->findOwnedOrFail($scrim, (int) $request->user()->id);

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
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (ScrimException|PointSystemException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Point system '{$updated->name}' updated.");
    }

    public function storeMatch(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'name' => ['nullable', 'string', 'max:255'],
            'map' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        try {
            $match = $this->matchService->createManualMatch($item, $data);
        } catch (ScrimException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Match '{$match->name}' created.");
    }

    public function generateMatches(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'count' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        try {
            $result = $this->matchService->createMatchShells(
                $item,
                isset($data['count']) ? (int) $data['count'] : null,
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$result['created']} match shell(s) created.");
    }

    public function destroyMatch(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['required', 'integer', 'exists:matches,id'],
        ]);

        $match = GameMatch::findOrFail((int) $data['match_id']);

        try {
            $this->matchService->deleteMatch($item, $match);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Match deleted.');
    }

    public function updateSessionSlots(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.team_id' => ['required', 'integer', 'exists:teams,id'],
            'slots.*.slot' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $this->matchService->updateSessionSlots($item, $data['slots']);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lobby slot lineup saved.');
    }

    public function importMatchTeams(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'shuffle' => ['sometimes', 'boolean'],
        ]);

        $match = \App\Models\GameMatch::findOrFail((int) $data['match_id']);

        try {
            $result = $this->matchService->importConfirmedTeamsIntoMatch(
                $item,
                $match,
                (bool) ($data['shuffle'] ?? false),
            );
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result['imported'] > 0
            ? "{$result['imported']} squad(s) imported into match with slots!"
            : 'All confirmed squads are already in this match.';

        return back()->with('success', $message);
    }

    public function publishRoom(Request $request, int $session): RedirectResponse
    {
        $item = ScrimSession::with('series')->findOrFail($session);
        $this->seriesService->findOwnedOrFail((int) $item->scrim_series_id, (int) $request->user()->id);

        $data = $request->validate([
            'match_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'string', 'max:64'],
            'room_password' => ['nullable', 'string', 'max:64'],
            'publish_room' => ['sometimes', 'boolean'],
        ]);

        try {
            $this->matchService->publishRoom($item, $data);
        } catch (ScrimException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Room credentials updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSeries(\App\Models\ScrimSeries $series): array
    {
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
            'point_system' => $series->pointSystem
                ? $this->serializePointSystem($series->pointSystem)
                : null,
            'auto_confirm_bookings' => $series->auto_confirm_bookings,
            'booking_opens_hours_before' => $series->booking_opens_hours_before,
            'booking_closes_minutes_before' => $series->booking_closes_minutes_before,
            'game' => $series->game ? ['id' => $series->game->id, 'name' => $series->game->name] : null,
            'game_id' => $series->game_id,
            'slots' => $series->slotTemplates->map(static fn ($s) => [
                'id' => $s->id,
                'label' => $s->label,
                'start_time' => substr((string) $s->start_time, 0, 5),
                'end_time' => substr((string) $s->end_time, 0, 5),
                'capacity' => $s->capacity,
                'sort_order' => $s->sort_order,
                'is_active' => $s->is_active,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSession(ScrimSession $session): array
    {
        $effective = $this->resultService->resolveEffectivePointSystemForSession($session);
        $effectivePs = $effective['point_system'];

        return [
            'id' => $session->id,
            'session_date' => $session->session_date?->toDateString(),
            'status' => $session->status instanceof \BackedEnum ? $session->status->value : $session->status,
            'starts_at' => $session->starts_at?->toIso8601String(),
            'ends_at' => $session->ends_at?->toIso8601String(),
            'booking_opens_at' => $session->booking_opens_at?->toIso8601String(),
            'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
            'booking_opens_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_opens_at),
            'booking_closes_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_closes_at),
            'is_bookable' => $this->sessionIsBookable($session),
            'is_full' => $this->sessionIsFull($session),
            'points_system_id' => $session->points_system_id,
            'point_system' => $session->pointSystem
                ? $this->serializePointSystem($session->pointSystem)
                : null,
            'effective_point_system' => $effectivePs
                ? $this->serializePointSystem($effectivePs)
                : null,
            'point_system_source' => $effective['source'],
            'pending_count' => (int) ($session->pending_count ?? 0),
            'waitlisted_count' => (int) ($session->waitlisted_count ?? 0),
            'confirmed_count' => (int) ($session->confirmed_count ?? 0),
            'slot' => $session->slotTemplate ? [
                'id' => $session->slotTemplate->id,
                'label' => $session->slotTemplate->displayLabel(),
                'label_raw' => $session->slotTemplate->label,
                'start_time' => substr((string) $session->slotTemplate->start_time, 0, 5),
                'end_time' => substr((string) $session->slotTemplate->end_time, 0, 5),
                'capacity' => $session->slotTemplate->resolvedCapacity(),
                'capacity_raw' => $session->slotTemplate->capacity,
                'is_active' => (bool) $session->slotTemplate->is_active,
            ] : null,
            'bookings' => $session->bookings->map(static fn ($b) => [
                'id' => $b->id,
                'reference_code' => $b->reference_code,
                'status' => $b->status instanceof \BackedEnum ? $b->status->value : $b->status,
                'slot' => $b->slot !== null ? (int) $b->slot : null,
                'team' => $b->team ? [
                    'id' => $b->team->id,
                    'name' => $b->team->name,
                    'short_name' => $b->team->short_name,
                    'players' => $b->team->players->map(static fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'game_uid' => $p->game_uid,
                        'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                        'country' => $p->country,
                        'user_id' => $p->user_id,
                    ])->values()->all(),
                ] : null,
            ])->values()->all(),
            'matches' => $session->matches->map(fn ($m) => $this->serializeMatch($m))->values()->all(),
            'confirmed_teams' => $session->bookings
                ->filter(static fn ($b) => ($b->status instanceof \BackedEnum ? $b->status->value : $b->status) === 'confirmed')
                ->sortBy(static fn ($b) => $b->slot ?? PHP_INT_MAX)
                ->map(static fn ($b) => [
                    'id' => $b->team?->id,
                    'name' => $b->team?->name,
                    'short_name' => $b->team?->short_name,
                    'slot' => $b->slot !== null ? (int) $b->slot : null,
                    'booking_id' => $b->id,
                ])
                ->filter(static fn ($t) => ! empty($t['id']))
                ->values()
                ->all(),
            'standings' => $session->standings->map(static fn ($row) => [
                'rank' => $row->rank,
                'points' => $row->points,
                'kills' => $row->kills,
                'wins' => $row->wins,
                'team' => $row->team ? [
                    'id' => $row->team->id,
                    'name' => $row->team->name,
                    'short_name' => $row->team->short_name,
                ] : null,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePendingRequest(ScrimBooking $booking): array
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
    private function serializeMatch(\App\Models\GameMatch $match): array
    {
        $submissions = $match->relationLoaded('submissions') ? $match->submissions : collect();
        $pendingSubmissionsCount = $submissions->where('status', MatchSubmissionStatus::Pending)->count();

        return [
            'id' => $match->id,
            'match_number' => $match->match_number,
            'name' => $match->name,
            'map' => $match->map,
            'status' => $match->status instanceof \BackedEnum ? $match->status->value : $match->status,
            'scheduled_at' => $match->scheduled_at?->format('Y-m-d\TH:i'),
            'room_id' => $match->room_id,
            'room_password' => $match->room_password,
            'room_published_at' => $match->room_published_at?->toIso8601String(),
            'submissions_count' => $submissions->count(),
            'pending_submissions_count' => $pendingSubmissionsCount,
            'submissions' => \App\Http\Resources\Tournament\MatchResultSubmissionResource::collection($submissions)->resolve(),
            'teams_count' => $match->teams->count(),
            'teams' => $match->teams->map(static fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'short_name' => $t->short_name,
                'slot' => $t->pivot?->slot,
                'lane' => $t->pivot?->lane,
                'status' => $t->pivot?->status,
                'players' => $t->players->map(static fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'game_uid' => $p->game_uid,
                    'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                ])->values()->all(),
            ])->values()->all(),
            'results' => $match->results->map(static function ($r) use ($match) {
                $playerResults = $match->playerResults
                    ->where('team_id', $r->team_id)
                    ->values();

                return [
                    'id' => $r->id,
                    'match_id' => $r->match_id,
                    'team_id' => $r->team_id,
                    'team_name' => $r->team?->name,
                    'team_short_name' => $r->team?->short_name,
                    'rank' => $r->rank,
                    'kills' => $r->kills,
                    'placement_points' => $r->placement_points,
                    'kill_points' => $r->kill_points,
                    'bonus_points' => $r->bonus_points,
                    'penalty_points' => $r->penalty_points,
                    'total_points' => $r->total_points,
                    'survival_time' => $r->survival_time,
                    'players' => $playerResults->map(static fn ($pr) => [
                        'id' => $pr->id,
                        'player_id' => $pr->player_id,
                        'player_name' => $pr->player?->name,
                        'name' => $pr->player?->name,
                        'kills' => (int) $pr->kills,
                        'assists' => (int) $pr->assists,
                        'damage' => (int) $pr->damage,
                        'headshots' => (int) $pr->headshots,
                        'revives' => (int) $pr->revives,
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ScrimSession>  $sessions
     * @return list<array<string, mixed>>
     */
    private function serializeSeriesTeams($sessions): array
    {
        $teams = [];

        foreach ($sessions as $session) {
            foreach ($session->bookings as $booking) {
                $team = $booking->team;
                if ($team === null) {
                    continue;
                }
                $teams[$team->id] = [
                    'id' => $team->id,
                    'name' => $team->name,
                    'short_name' => $team->short_name,
                    'players' => $team->players->map(static fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'game_uid' => $p->game_uid,
                        'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                    ])->values()->all(),
                ];
            }

            foreach ($session->matches as $match) {
                foreach ($match->teams as $team) {
                    $teams[$team->id] = [
                        'id' => $team->id,
                        'name' => $team->name,
                        'short_name' => $team->short_name,
                        'players' => $team->players->map(static fn ($p) => [
                            'id' => $p->id,
                            'name' => $p->name,
                            'game_uid' => $p->game_uid,
                            'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
                        ])->values()->all(),
                    ];
                }
            }
        }

        return array_values($teams);
    }

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * @return list<array<string, mixed>>
     */
    private function serializeSelectablePointSystems(?\App\Models\ScrimSeries $series = null): array
    {
        $systems = [];
        $seen = [];

        $push = function (?\App\Models\PointSystem $ps) use (&$systems, &$seen): void {
            if ($ps === null) {
                return;
            }
            $id = (int) $ps->id;
            if (isset($seen[$id])) {
                return;
            }
            $seen[$id] = true;
            $systems[] = $this->serializePointSystem($ps->loadMissing('rules'));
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
    private function serializePointSystem(\App\Models\PointSystem $pointSystem): array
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

    private function sessionIsFull(ScrimSession $session): bool
    {
        $capacity = $session->slotTemplate?->resolvedCapacity()
            ?? (int) ($session->series?->max_teams_per_slot ?? 0);
        if ($capacity <= 0) {
            return false;
        }

        $occupied = (int) ($session->confirmed_count ?? 0) + (int) ($session->pending_count ?? 0);

        return $occupied >= $capacity;
    }

    private function sessionIsBookable(ScrimSession $session): bool
    {
        if ($session->status !== \App\Enums\ScrimSessionStatus::Open) {
            return false;
        }

        if ($session->booking_opens_at !== null && now()->lt($session->booking_opens_at)) {
            return false;
        }

        if ($session->booking_closes_at !== null && now()->gt($session->booking_closes_at)) {
            return false;
        }

        return ! $this->sessionIsFull($session);
    }
}
