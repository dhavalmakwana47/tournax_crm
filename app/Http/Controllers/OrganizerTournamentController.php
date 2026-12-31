<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateTournamentAction;
use App\Actions\Tournament\EnsureGroupPointSystemAction;
use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Actions\Tournament\GetTournamentPlayerLeaderboardsAction;
use App\Actions\Tournament\GetTournamentMetadataAction;
use App\Actions\Tournament\UpdateTournamentAction;
use App\DTOs\CreateTournamentDTO;
use App\DTOs\OrganizerTournamentFilterDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Enums\TournamentStatus;
use App\Exceptions\IncompleteChildrenException;
use App\Exceptions\PlanQuotaException;
use App\Http\Requests\Tournament\CreateTournamentRequest;
use App\Http\Requests\Tournament\ListOrganizerTournamentsRequest;
use App\Http\Requests\Tournament\UpdateTournamentStatusRequest;
use App\Http\Requests\Tournament\UpdateWebTournamentRequest;
use App\Http\Resources\Tournament\PointSystemResource;
use App\Http\Resources\Tournament\StageResource;
use App\Http\Resources\Tournament\TeamResource;
use App\Http\Resources\Tournament\TournamentParticipationRequestResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\LiveMatchScoreRepositoryInterface;
use App\Repositories\Contracts\PointSystemRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Admin\AiUsageService;
use App\Services\TournamentPollService;
use App\Services\TournamentRegistrationService;
use App\Services\TournamentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerTournamentController extends Controller
{
    public function __construct(
        private readonly CreateTournamentAction     $createAction,
        private readonly UpdateTournamentAction     $updateAction,
        private readonly GetTournamentMetadataAction $metaAction,
        private readonly EnsureGroupPointSystemAction $ensurePointSystemAction,
        private readonly GetTournamentLeaderboardsAction $leaderboardsAction,
        private readonly GetTournamentPlayerLeaderboardsAction $playerLeaderboardsAction,
        private readonly TournamentRepositoryInterface $repository,
        private readonly TeamRepositoryInterface       $teamRepository,
        private readonly PointSystemRepositoryInterface $pointSystemRepository,
        private readonly LiveMatchScoreRepositoryInterface $liveMatchScoreRepository,
        private readonly TournamentRegistrationService $registrationService,
        private readonly AiUsageService $aiUsageService,
        private readonly TournamentService $tournamentService,
        private readonly GameRepositoryInterface $gameRepository,
        private readonly TournamentPollService $pollService,
    ) {}

    /**
     * Display a listing of tournaments created by the organizer.
     */
    public function index(ListOrganizerTournamentsRequest $request): InertiaResponse
    {
        $userId = (int) $request->user()->id;
        $filters = OrganizerTournamentFilterDTO::fromArray($request->validated());

        $tournaments = $this->tournamentService->listOrganizerFiltered($userId, $filters, 12);
        $statusCounts = $this->tournamentService->organizerStatusCounts($userId);
        $games = $this->gameRepository->allActive()
            ->map(static fn ($game): array => ['id' => $game->id, 'name' => $game->name])
            ->values()
            ->all();

        return Inertia::render('Organizer/Tournaments/Index', [
            'tournaments'   => TournamentResource::collection($tournaments),
            'filters'       => [
                'status'  => $filters->status ?? 'all',
                'search'  => $filters->search ?? '',
                'game_id' => $filters->gameId !== null ? (string) $filters->gameId : '',
                'sort'    => $filters->sort,
            ],
            'statusCounts'  => $statusCounts,
            'games'         => $games,
            'currentStatus' => $filters->status,
            'metadata'      => $this->metaAction->handle(),
        ]);
    }

    /**
     * Show the tournament creation form.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Organizer/Tournaments/Create', [
            'metadata' => $this->metaAction->handle(),
            'tournamentCopilotEnabled' => $this->aiUsageService->isTournamentCopilotEnabled(),
        ]);
    }

    /**
     * Store a newly created tournament in storage.
     */
    public function store(CreateTournamentRequest $request): RedirectResponse
    {
        $dto = CreateTournamentDTO::fromArray($request->validated(), (int) $request->user()->id);

        try {
            $tournament = $this->createAction->handle($dto);
        } catch (PlanQuotaException $e) {
            return back()->withInput()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return redirect()
            ->route('organizer.tournaments.index')
            ->with('success', "Tournament '{$tournament->name}' created successfully!");
    }

    /**
     * Display the specified tournament details.
     */
    public function show(Request $request, int $tournament): InertiaResponse
    {
        $item = $this->repository->findById($tournament);

        abort_if((int) $item->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        $this->liveMatchScoreRepository->ensureTournamentObsToken($item);

        $item->load([
            'settings',
            'game',
            'stages' => fn ($q) => $q->orderBy('order')->with([
                'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                    'groups' => fn ($g) => $g->orderBy('display_order')->with([
                        'teams',
                        'matches' => fn ($m) => $m->orderBy('match_number')->with([
                            'groups',
                            'teams',
                            'results.team',
                            'results.match.playerResults.player',
                            'submissions' => fn ($s) => $s->with([
                                'team:id,name,short_name',
                                'submittedBy:id,name,username,avatar',
                                'reviewer:id,name',
                            ])->orderByDesc('created_at'),
                        ]),
                        'pointSystems.rules' => fn ($pr) => $pr->orderBy('placement'),
                    ]),
                ]),
            ]),
        ]);

        foreach ($item->stages as $stage) {
            foreach ($stage->rounds as $round) {
                foreach ($round->groups as $group) {
                    if ($group->pointSystems->isEmpty()) {
                        $pointSystem = $this->ensurePointSystemAction->handle($group);
                        $group->setRelation('pointSystems', collect([$pointSystem]));
                    }
                }
            }
        }

        $teams = $this->teamRepository->getByTournament($item->id);
        $item->setAttribute('tournament_teams_count', $teams->count());

        return Inertia::render('Organizer/Tournaments/Show', [
            'tournament'            => new TournamentResource($item),
            'stages'                => StageResource::collection($item->stages),
            'teams'                 => TeamResource::collection($teams),
            'participationRequests' => TournamentParticipationRequestResource::collection(
                $this->registrationService->listParticipationRequests($item->id),
            ),
            'defaultPointSystems'   => PointSystemResource::collection($this->pointSystemRepository->getGlobalDefaults()),
            'leaderboards'          => $this->leaderboardsAction->handle($item),
            'playerLeaderboards'    => $this->playerLeaderboardsAction->handle($item),
            'polls'                 => $this->pollService->listForOrganizer($item),
            'metadata'              => $this->metaAction->handle(),
            'initialTab'            => $request->query('tab', 'overview'),
        ]);
    }

    /**
     * Show the form for editing the specified tournament.
     */
    public function edit(Request $request, int $tournament): InertiaResponse
    {
        $item = $this->repository->findById($tournament);

        abort_if((int) $item->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        return Inertia::render('Organizer/Tournaments/Edit', [
            'tournament' => new TournamentResource($item),
            'metadata' => $this->metaAction->handle(),
        ]);
    }

    /**
     * Update the specified tournament in storage.
     */
    public function update(UpdateWebTournamentRequest $request, int $tournament): RedirectResponse
    {
        $item = $this->repository->findById($tournament);

        abort_if((int) $item->created_by !== (int) $request->user()->id, 403, 'Unauthorized access to this tournament.');

        $dto = UpdateTournamentDTO::fromArray($request->validated());

        try {
            $updated = $this->updateAction->handle($item, $dto);
        } catch (IncompleteChildrenException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (PlanQuotaException $e) {
            return back()->withInput()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return redirect()
            ->route('organizer.tournaments.show', $updated->id)
            ->with('success', "Tournament '{$updated->name}' updated successfully!");
    }

    /**
     * Quick-update tournament lifecycle status from the workspace header.
     */
    public function updateStatus(UpdateTournamentStatusRequest $request, int $tournament): RedirectResponse
    {
        $item = $this->repository->findById($tournament);
        $status = TournamentStatus::from((string) $request->validated('status'));

        try {
            $updated = $this->tournamentService->updateStatus($item, $status);
        } catch (IncompleteChildrenException $e) {
            return back()->with('error', $e->getMessage());
        } catch (PlanQuotaException $e) {
            return back()->with('error', $e->getMessage())->with('upgrade_required', true);
        }

        return back()
            ->with('success', "Tournament '{$updated->name}' status changed to " . ucfirst($status->value) . '.');
    }
}
