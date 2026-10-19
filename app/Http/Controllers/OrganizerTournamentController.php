<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tournament\CreateTournamentAction;
use App\Actions\Tournament\GetTournamentMetadataAction;
use App\Actions\Tournament\ListMyTournamentsAction;
use App\Actions\Tournament\UpdateTournamentAction;
use App\DTOs\CreateTournamentDTO;
use App\DTOs\UpdateTournamentDTO;
use App\Http\Requests\Tournament\CreateTournamentRequest;
use App\Http\Requests\Tournament\UpdateWebTournamentRequest;
use App\Http\Resources\Tournament\StageResource;
use App\Http\Resources\Tournament\TeamResource;
use App\Http\Resources\Tournament\TournamentResource;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class OrganizerTournamentController extends Controller
{
    public function __construct(
        private readonly CreateTournamentAction     $createAction,
        private readonly UpdateTournamentAction     $updateAction,
        private readonly ListMyTournamentsAction     $listAction,
        private readonly GetTournamentMetadataAction $metaAction,
        private readonly TournamentRepositoryInterface $repository,
        private readonly TeamRepositoryInterface       $teamRepository,
    ) {}

    /**
     * Display a listing of tournaments created by the organizer.
     */
    public function index(Request $request): InertiaResponse
    {
        $status = $request->query('status');
        $tournaments = $this->listAction->handle(
            (int) $request->user()->id,
            12,
            $status,
            ['settings', 'game', 'stages']
        );

        return Inertia::render('Organizer/Tournaments/Index', [
            'tournaments' => TournamentResource::collection($tournaments),
            'currentStatus' => $status,
            'metadata' => $this->metaAction->handle(),
        ]);
    }

    /**
     * Show the tournament creation form.
     */
    public function create(): InertiaResponse
    {
        return Inertia::render('Organizer/Tournaments/Create', [
            'metadata' => $this->metaAction->handle(),
        ]);
    }

    /**
     * Store a newly created tournament in storage.
     */
    public function store(CreateTournamentRequest $request): RedirectResponse
    {
        $dto = CreateTournamentDTO::fromArray($request->validated(), (int) $request->user()->id);
        $tournament = $this->createAction->handle($dto);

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

        $item->load([
            'settings',
            'game',
            'stages' => fn ($q) => $q->orderBy('order')->with([
                'rounds' => fn ($r) => $r->orderBy('round_number')->with([
                    'groups' => fn ($g) => $g->orderBy('display_order')->with([
                        'teams',
                        'matches' => fn ($m) => $m->orderBy('match_number'),
                    ]),
                ]),
            ]),
        ]);

        return Inertia::render('Organizer/Tournaments/Show', [
            'tournament' => new TournamentResource($item),
            'stages'     => StageResource::collection($item->stages),
            'teams'      => TeamResource::collection($this->teamRepository->getByTournament($item->id)),
            'metadata'   => $this->metaAction->handle(),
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
        $updated = $this->updateAction->handle($item, $dto);

        return redirect()
            ->route('organizer.tournaments.show', $updated->id)
            ->with('success', "Tournament '{$updated->name}' updated successfully!");
    }
}
