<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\Player\ClaimPlayerSlotDTO;
use App\DTOs\Player\SaveSquadPresetDTO;
use App\Exceptions\PlayerSlotClaimException;
use App\Http\Requests\Player\ClaimPlayerSlotRequest;
use App\Http\Requests\Player\SaveSquadPresetRequest;
use App\Services\Player\PlayerSquadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerSquadController extends Controller
{
    public function __construct(
        private readonly PlayerSquadService $squadService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $prefillClaim = strtoupper(trim((string) $request->query('claim', '')));

        return Inertia::render('Player/Squads', [
            'squadData'        => $this->squadService->buildSquadsPage((int) $user->id),
            'prefillClaimCode' => $prefillClaim,
        ]);
    }

    public function teams(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Player/Teams', [
            'teams' => $this->squadService->buildTeamsPage((int) $user->id),
        ]);
    }

    public function storePreset(SaveSquadPresetRequest $request): RedirectResponse
    {
        $dto = SaveSquadPresetDTO::fromArray($request->validated());
        $preset = $this->squadService->savePreset((int) $request->user()->id, $dto);

        return back()->with('success', "Squad preset '{$preset->name}' saved! You can autofill tournaments with it in 1 click.");
    }

    public function updatePreset(SaveSquadPresetRequest $request, int $preset): RedirectResponse
    {
        $dto = SaveSquadPresetDTO::fromArray($request->validated());
        $updated = $this->squadService->updatePreset((int) $request->user()->id, $preset, $dto);

        return back()->with('success', "Squad preset '{$updated->name}' updated.");
    }

    public function destroyPreset(Request $request, int $preset): RedirectResponse
    {
        $this->squadService->deletePreset((int) $request->user()->id, $preset);

        return back()->with('success', 'Squad preset removed.');
    }

    public function claimSlot(ClaimPlayerSlotRequest $request): RedirectResponse
    {
        $dto = ClaimPlayerSlotDTO::fromArray($request->validated());

        try {
            $claimed = $this->squadService->claimSlot((int) $request->user()->id, $dto);
        } catch (PlayerSlotClaimException $exception) {
            return back()
                ->withErrors(['claim_token' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        $teamName = $claimed->team?->name ?? 'team';

        return back()->with('success', "Roster slot '{$claimed->name}' on {$teamName} is now linked to your account.");
    }

    public function generateClaimToken(Request $request, int $team, int $player): RedirectResponse
    {
        try {
            $issued = $this->squadService->generateInviteToken((int) $request->user()->id, $team, $player);
        } catch (PlayerSlotClaimException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Claim code {$issued->claim_token} is ready for {$issued->name}. Share it so they can link their account.");
    }
}

