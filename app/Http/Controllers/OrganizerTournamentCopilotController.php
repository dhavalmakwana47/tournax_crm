<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateTournamentFromCopilotAction;
use App\DTOs\CreateTournamentDTO;
use App\DTOs\Tournament\GenerateTournamentCopilotDTO;
use App\DTOs\Tournament\TournamentCopilotBlueprintDTO;
use App\Enums\AiFeature;
use App\Exceptions\GroupException;
use App\Exceptions\MatchException;
use App\Exceptions\PlanQuotaException;
use App\Exceptions\PointSystemException;
use App\Exceptions\TournamentCopilotException;
use App\Http\Requests\Tournament\ApplyTournamentCopilotRequest;
use App\Http\Requests\Tournament\GenerateTournamentSetupRequest;
use App\Http\Resources\Tournament\TournamentCopilotResource;
use App\Services\Admin\AiUsageService;
use App\Services\Tournament\TournamentCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class OrganizerTournamentCopilotController extends Controller
{
    public function __construct(
        private readonly TournamentCopilotService $copilot,
        private readonly CreateTournamentFromCopilotAction $applyAction,
        private readonly AiUsageService $aiUsageService,
    ) {}

    public function generate(GenerateTournamentSetupRequest $request): JsonResponse
    {
        $result = $this->copilot->generate(
            GenerateTournamentCopilotDTO::fromRequest($request),
            (int) $request->user()->id,
        );

        return (new TournamentCopilotResource($result))
            ->additional(['success' => true])
            ->response();
    }

    public function applyBlueprint(ApplyTournamentCopilotRequest $request): RedirectResponse
    {
        try {
            $this->aiUsageService->ensureFeatureEnabled(AiFeature::TournamentCopilot);
        } catch (MatchException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $dto = CreateTournamentDTO::fromArray($request->validated(), (int) $request->user()->id);
        $blueprint = TournamentCopilotBlueprintDTO::fromArray($request->validated());

        try {
            $tournament = $this->applyAction->handle($dto, $blueprint);
        } catch (PlanQuotaException $e) {
            return back()->withInput()->with('error', $e->getMessage())->with('upgrade_required', true);
        } catch (TournamentCopilotException|GroupException|PointSystemException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('organizer.tournaments.show', $tournament->id)
            ->with('success', "Tournament '{$tournament->name}' launched with the copilot blueprint.");
    }
}
