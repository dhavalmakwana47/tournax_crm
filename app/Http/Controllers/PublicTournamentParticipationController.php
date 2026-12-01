<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\PlayerRole;
use App\Http\Requests\Tournament\SubmitPublicParticipationRequest;
use App\Http\Resources\Tournament\PublicTournamentDetailResource;
use App\Services\TournamentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PublicTournamentParticipationController extends Controller
{
    public function __construct(
        private readonly TournamentRegistrationService $registrationService,
    ) {}

    public function show(string $slug): InertiaResponse
    {
        $tournament = $this->registrationService->getPublicTournamentForForm($slug);

        return Inertia::render('Tournaments/Register', [
            'tournament'          => (new PublicTournamentDetailResource($tournament))->resolve(),
            'registrationSummary' => $this->registrationService->registrationSummary($tournament),
            'playerRoles'         => array_map(
                static fn (PlayerRole $role): array => [
                    'value' => $role->value,
                    'label' => match ($role) {
                        PlayerRole::IGL => 'IGL (In-Game Leader)',
                        default         => ucfirst($role->value),
                    },
                ],
                PlayerRole::cases(),
            ),
            'submittedRequest' => session('submitted_participation_request'),
        ]);
    }

    public function store(SubmitPublicParticipationRequest $request, string $slug): RedirectResponse
    {
        $tournament = $this->registrationService->getPublicTournamentForForm($slug);
        $dto = SubmitParticipationRequestDTO::fromArray($request->validated());
        $created = $this->registrationService->submitPublicRequest($tournament, $dto);

        return redirect()
            ->route('tournaments.register', $tournament->slug)
            ->with('success', "Participation request for '{$created->team_name}' submitted! Wait for the organiser to review and approve your team.")
            ->with('submitted_participation_request', [
                'id'           => $created->id,
                'team_name'    => $created->team_name,
                'short_name'   => $created->short_name,
                'player_count' => count((array) $created->players),
                'status'       => $created->status?->value ?? $created->status,
                'submitted_at' => $created->created_at?->toISOString(),
            ]);
    }
}

