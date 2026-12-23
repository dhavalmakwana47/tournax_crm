<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\PlayerSquadPreset;
use App\Models\ScrimSession;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use App\Services\PublicScrimService;
use App\Services\Scrim\ScrimBookingService;
use App\Services\Scrim\ScrimResultService;
use App\Services\Seo\SeoService;
use App\Services\TournamentPollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicScrimController extends Controller
{
    public function __construct(
        private readonly PublicScrimService $scrimService,
        private readonly ScrimBookingService $bookingService,
        private readonly PlayerSquadService $playerSquadService,
        private readonly PlayerStatsService $playerStatsService,
        private readonly SeoService $seoService,
        private readonly ScrimResultService $scrimResultService,
        private readonly TournamentPollService $pollService,
    ) {}

    public function show(Request $request, string $slug): InertiaResponse
    {
        $series = $this->scrimService->findActiveBySlug($slug);
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $standingsPeriod = $request->string('standings_period')->toString() ?: 'all';
        $standingsFrom = $request->string('standings_from')->toString() ?: null;
        $standingsTo = $request->string('standings_to')->toString() ?: null;

        $guestToken = $request->cookie(PublicTournamentPollController::VOTER_COOKIE_NAME);
        $voterKey = $this->pollService->resolveVoterKey(
            $request->user()?->id,
            is_string($guestToken) ? $guestToken : null,
            $request->ip(),
        );

        return Inertia::render('Scrims/Show', [
            'series' => $this->scrimService->serializeSeriesDetail($series),
            'sessions' => $this->scrimService->openSessionsForDate($series, $date),
            'seriesStandings' => $this->scrimResultService->getCumulativeStandingsPayload(
                $series,
                $standingsPeriod,
                $standingsFrom,
                $standingsTo,
            ),
            'polls' => $this->pollService->listForPublicScrim($series, $request->user()?->id, $voterKey),
            'filters' => [
                'date'             => $date,
                'standings_period' => $standingsPeriod,
                'standings_from'   => $standingsFrom,
                'standings_to'     => $standingsTo,
            ],
            'initialTab' => $request->string('tab')->toString() ?: 'format',
        ])->with('seo', $seo = $this->seoService->forScrimDetail($series))->withViewData('seo', $seo);
    }

    public function leaderboard(string $slug, int $session): InertiaResponse
    {
        $series = $this->scrimService->findActiveBySlug($slug);
        $scrimSession = ScrimSession::query()
            ->with(['slotTemplate'])
            ->where('scrim_series_id', $series->id)
            ->whereKey($session)
            ->firstOrFail();

        return Inertia::render('Scrims/Leaderboard', [
            'series' => $this->scrimService->serializeSeriesDetail($series),
            'session' => $this->scrimService->serializeSessionLeaderboard($series, $scrimSession),
        ])->with('seo', $seo = $this->seoService->forScrimLeaderboard($series, $scrimSession))->withViewData('seo', $seo);
    }

    public function register(Request $request, string $slug): InertiaResponse
    {
        $series = $this->scrimService->findActiveBySlug($slug);
        $date = $request->string('date')->toString() ?: now()->toDateString();
        $user = $request->user();
        $lookupCode = trim((string) $request->query('ref', ''));
        $lookupResult = $lookupCode !== ''
            ? $this->bookingService->lookupStatus((int) $series->id, $lookupCode)
            : null;

        $presets = [];
        $savedLineups = [];
        $defaultGameProfile = null;
        $isPlayer = false;

        if ($user !== null) {
            $userId = (int) $user->id;
            $isPlayer = $user->hasRole(RoleEnum::Player->value);
            $presets = $isPlayer
                ? $this->playerSquadService->listPresetsForUser($userId)
                : [];

            $savedLineups = $isPlayer
                ? $this->playerSquadService->getAutofillOptionsForRegistration($userId)
                : [];
            $gameProfiles = $isPlayer
                ? $this->playerStatsService->getGameProfilesPayload($userId)
                : [];
            $defaultGameProfile = collect($gameProfiles)
                ->first(fn (array $profile): bool => (int) ($profile['game_id'] ?? 0) === (int) $series->game_id)
                ?? ($gameProfiles[0] ?? null);
        }

        return Inertia::render('Scrims/Register', [
            'series' => $this->scrimService->serializeSeriesDetail($series),
            'sessions' => $this->scrimService->openSessionsForDate($series, $date),
            'presets' => $presets,
            'filters' => ['date' => $date],
            'isPlayer' => $isPlayer,
            'isLoggedIn' => $user !== null,
            'playerRoles' => PlayerRole::options(),
            'savedLineups' => $savedLineups,
            'defaultGameProfile' => $defaultGameProfile,
            'submittedBooking' => session('submitted_scrim_booking'),
            'lookupResult' => $lookupResult,
        ])->with('seo', $seo = $this->seoService->forScrimRegistration($series))->withViewData('seo', $seo);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()
                ->guest(route('portal.login', ['role' => 'player']))
                ->with('error', 'Sign in as a player to register for this scrim.');
        }

        abort_unless(
            $user->hasRole(RoleEnum::Player->value),
            403,
            'Only signed-in Player accounts can register squads for scrims.'
        );

        $series = $this->scrimService->findActiveBySlug($slug);
        $maxPlayers = max(1, (int) $series->max_players_per_team);

        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:scrim_sessions,id'],
            'preset_id' => ['nullable', 'integer', 'exists:player_squad_presets,id'],
            'name' => ['required_without:preset_id', 'nullable', 'string', 'min:2', 'max:40'],
            'short_name' => ['nullable', 'string', 'max:6'],
            'country' => ['nullable', 'string', 'max:4'],
            'players' => ['required_without:preset_id', 'nullable', 'array', 'min:1', 'max:'.$maxPlayers],
            'players.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'players.*.name' => ['required_without:preset_id', 'nullable', 'string', 'min:1', 'max:20'],
            'players.*.game_uid' => ['required_without:preset_id', 'nullable', 'string', 'regex:/^\d{2,18}$/'],
            'players.*.role' => ['required_without:preset_id', 'nullable', Rule::enum(PlayerRole::class)],
            'players.*.country' => ['nullable', 'string', 'max:3'],
        ], [
            'players.required_without' => 'Please add at least one player to your roster.',
            'players.max' => 'Roster exceeds the maximum players allowed per team for this scrim.',
            'players.*.name.required_without' => 'Each player must have an in-game name (IGN).',
            'players.*.game_uid.required_without' => 'Each player must have a valid numeric Game UID.',
            'players.*.game_uid.regex' => 'Each player Game UID must contain only 2 to 18 digits (numbers only).',
            'players.*.role.required_without' => 'Please choose a role for each player.',
        ]);

        $sessionOk = ScrimSession::query()
            ->whereKey((int) $data['session_id'])
            ->where('scrim_series_id', $series->id)
            ->where('status', ScrimSessionStatus::Open)
            ->exists();

        if (! $sessionOk) {
            return back()->withInput()->with('error', 'That lobby is not open for booking.');
        }

        $payload = $data;
        unset($payload['preset_id']);

        if (! empty($data['preset_id'])) {
            $preset = PlayerSquadPreset::query()
                ->with('players')
                ->where('user_id', (int) $user->id)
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

            $payload = [
                'name' => (string) $preset->name,
                'short_name' => $preset->short_name,
                'country' => $preset->country,
                'players' => $players,
            ];
        }

        try {
            $booking = $this->bookingService->registerPlayer(
                (int) $data['session_id'],
                (int) $user->id,
                $payload,
            )->loadMissing(['team.players', 'session.slotTemplate']);
        } catch (ValidationException $e) {
            throw $e;
        } catch (ScrimException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $teamName = $booking->team?->name ?? 'Squad';
        $status = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;
        $playerCount = $booking->team?->players?->count()
            ?? count((array) ($payload['players'] ?? []));
        $date = $booking->session?->session_date;
        $dateString = $date instanceof \DateTimeInterface
            ? $date->format('Y-m-d')
            : (is_string($date) ? $date : now()->toDateString());
        $referenceCode = $booking->reference_code;

        return redirect()
            ->route('scrims.register', [
                'slug' => $series->slug,
                'date' => $dateString,
                'ref' => $referenceCode,
            ])
            ->with('success', "Participation submitted for '{$teamName}'. Save reference code {$referenceCode} to track your status.")
            ->with('submitted_scrim_booking', [
                'id' => $booking->id,
                'reference_code' => $referenceCode,
                'team_name' => $teamName,
                'short_name' => $booking->team?->short_name,
                'player_count' => $playerCount,
                'status' => $status,
                'session_date' => $dateString,
                'session_label' => $booking->session?->slotTemplate?->displayLabel()
                    ?? \App\Support\TimeDisplay::time($booking->session?->starts_at),
            ]);
    }
}
