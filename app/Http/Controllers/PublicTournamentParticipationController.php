<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Http\Requests\Tournament\SubmitPublicParticipationRequest;
use App\Http\Resources\Tournament\PublicTournamentDetailResource;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use App\Services\Seo\SeoService;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicTournamentParticipationController extends Controller
{
    public function __construct(
        private readonly TournamentRegistrationService $registrationService,
        private readonly PlayerSquadService $playerSquadService,
        private readonly PlayerStatsService $playerStatsService,
        private readonly SeoService $seoService,
    ) {}

    public function show(Request $request, string $slug): InertiaResponse
    {
        $tournament = $this->registrationService->getPublicTournamentForForm($slug);
        $lookupCode = trim((string) $request->query('ref', ''));
        $lookupResult = $lookupCode !== ''
            ? $this->registrationService->lookupStatus($tournament, $lookupCode)
            : null;
        $user = $request->user();
        $isPlayer = $user !== null && $user->hasRole(RoleEnum::Player->value);
        $savedLineups = $isPlayer
            ? $this->playerSquadService->getAutofillOptionsForRegistration((int) $user->id)
            : [];
        $gameProfiles = $isPlayer
            ? $this->playerStatsService->getGameProfilesPayload((int) $user->id)
            : [];
        $defaultGameProfile = collect($gameProfiles)
            ->first(fn (array $profile): bool => (int) ($profile['game_id'] ?? 0) === (int) $tournament->game_id)
            ?? ($gameProfiles[0] ?? null);

        return Inertia::render('Tournaments/Register', [
            'tournament'          => (new PublicTournamentDetailResource($tournament))->resolve(),
            'registrationSummary' => $this->registrationService->registrationSummary($tournament),
            'playerRoles'         => PlayerRole::options(),
            'submittedRequest'    => session('submitted_participation_request'),
            'lookupResult'        => $lookupResult,
            'savedLineups'        => $savedLineups,
            'defaultGameProfile'  => $defaultGameProfile,
        ])->with('seo', $seo = $this->seoService->forTournamentRegistration($tournament))->withViewData('seo', $seo);
    }

    public function store(SubmitPublicParticipationRequest $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user !== null && $user->hasRole(RoleEnum::Player->value),
            403,
            'Only signed-in Player accounts can register teams for tournaments or scrims.'
        );

        $tournament = $this->registrationService->getPublicTournamentForForm($slug);
        $dto = SubmitParticipationRequestDTO::fromArray($request->validated(), (int) $user->id);
        $created = $this->registrationService->submitPublicRequest($tournament, $dto);

        return redirect()
            ->route('tournaments.register', $tournament->slug)
            ->with('success', "Participation request for '{$created->team_name}' submitted! Save reference code {$created->reference_code} to track your status.")
            ->with('submitted_participation_request', [
                'id'             => $created->id,
                'reference_code' => $created->reference_code,
                'team_name'      => $created->team_name,
                'short_name'     => $created->short_name,
                'player_count'   => count((array) $created->players),
                'status'         => $created->status?->value ?? $created->status,
                'submitted_at'   => $created->created_at?->toISOString(),
            ]);
    }
}

