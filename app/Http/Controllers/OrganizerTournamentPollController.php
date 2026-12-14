<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PollStatus;
use App\Exceptions\TournamentPollException;
use App\Http\Requests\Tournament\CreateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollStatusRequest;
use App\Http\Resources\Tournament\TournamentPollResource;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerTournamentPollController extends Controller
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly TournamentPollService $pollService,
    ) {}

    public function store(CreateTournamentPollRequest $request, int $tournament): JsonResponse
    {
        $item = $this->tournamentRepository->findById($tournament);

        try {
            $poll = $this->pollService->createPoll($item, $request->toDTO());

            return response()->json([
                'message' => 'Poll created successfully.',
                'data' => (new TournamentPollResource($poll))->resolve(),
            ], 201);
        } catch (TournamentPollException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['message' => $e->getMessage()], $status);
        }
    }

    public function update(UpdateTournamentPollRequest $request, int $tournament, int $poll): JsonResponse
    {
        $item = $this->tournamentRepository->findById($tournament);

        try {
            $updated = $this->pollService->updatePoll($item, $poll, $request->toUpdateDTO());

            return response()->json([
                'message' => 'Poll configuration updated successfully.',
                'data' => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['message' => $e->getMessage()], $status);
        }
    }

    public function toggleStatus(
        UpdateTournamentPollStatusRequest $request,
        int $tournament,
        int $poll
    ): JsonResponse {
        $item = $this->tournamentRepository->findById($tournament);
        $status = PollStatus::from((string) $request->validated('status'));

        try {
            $updated = $this->pollService->toggleStatus($item, $poll, $status, (int) $request->user()->id);

            return response()->json([
                'message' => $status === PollStatus::Active ? 'Poll reopened.' : 'Poll closed.',
                'data' => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['message' => $e->getMessage()], $code);
        }
    }

    public function destroy(Request $request, int $tournament, int $poll): JsonResponse
    {
        $item = $this->tournamentRepository->findById($tournament);

        try {
            $this->pollService->deletePoll($item, $poll, (int) $request->user()->id);

            return response()->json([
                'message' => 'Poll deleted.',
            ]);
        } catch (TournamentPollException $e) {
            $code = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

            return response()->json(['message' => $e->getMessage()], $code);
        }
    }
}

