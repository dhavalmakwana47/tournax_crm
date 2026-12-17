<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PollStatus;
use App\Exceptions\TournamentPollException;
use App\Http\Requests\Tournament\CreateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollRequest;
use App\Http\Requests\Tournament\UpdateTournamentPollStatusRequest;
use App\Http\Resources\Tournament\TournamentPollResource;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizerScrimPollController extends Controller
{
    public function __construct(
        private readonly ScrimRepositoryInterface $scrimRepository,
        private readonly TournamentPollService $pollService,
    ) {}

    public function store(CreateTournamentPollRequest $request, int $scrim): JsonResponse
    {
        $series = $this->scrimRepository->findById($scrim);

        try {
            $poll = $this->pollService->createScrimPoll($series, $request->toDTO());

            return response()->json([
                'message' => 'Poll created successfully.',
                'data'    => (new TournamentPollResource($poll))->resolve(),
            ], 201);
        } catch (TournamentPollException $e) {
            return $this->errorResponse($e);
        }
    }

    public function update(UpdateTournamentPollRequest $request, int $scrim, int $poll): JsonResponse
    {
        $series = $this->scrimRepository->findById($scrim);

        try {
            $updated = $this->pollService->updateScrimPoll($series, $poll, $request->toUpdateDTO());

            return response()->json([
                'message' => 'Poll configuration updated successfully.',
                'data'    => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            return $this->errorResponse($e);
        }
    }

    public function toggleStatus(
        UpdateTournamentPollStatusRequest $request,
        int $scrim,
        int $poll
    ): JsonResponse {
        $series = $this->scrimRepository->findById($scrim);
        $status = PollStatus::from((string) $request->validated('status'));

        try {
            $updated = $this->pollService->toggleScrimStatus($series, $poll, $status, (int) $request->user()->id);

            return response()->json([
                'message' => $status === PollStatus::Active ? 'Poll reopened.' : 'Poll closed.',
                'data'    => (new TournamentPollResource($updated))->resolve(),
            ]);
        } catch (TournamentPollException $e) {
            return $this->errorResponse($e);
        }
    }

    public function destroy(Request $request, int $scrim, int $poll): JsonResponse
    {
        $series = $this->scrimRepository->findById($scrim);

        try {
            $this->pollService->deleteScrimPoll($series, $poll, (int) $request->user()->id);

            return response()->json([
                'message' => 'Poll deleted.',
            ]);
        } catch (TournamentPollException $e) {
            return $this->errorResponse($e);
        }
    }

    private function errorResponse(TournamentPollException $e): JsonResponse
    {
        $status = str_contains(strtolower($e->getMessage()), 'authorized') ? 403 : 422;

        return response()->json(['message' => $e->getMessage()], $status);
    }
}

