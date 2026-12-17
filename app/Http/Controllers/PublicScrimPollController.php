<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\TournamentPollException;
use App\Http\Requests\Public\CastPollVoteRequest;
use App\Services\PublicScrimService;
use App\Services\TournamentPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PublicScrimPollController extends Controller
{
    public function __construct(
        private readonly PublicScrimService $publicScrimService,
        private readonly TournamentPollService $pollService,
    ) {}

    public function vote(CastPollVoteRequest $request, string $slug, int $poll): JsonResponse
    {
        $series         = $this->publicScrimService->findActiveBySlug($slug);
        $guestToken     = $request->cookie(PublicTournamentPollController::VOTER_COOKIE_NAME);
        $newCookieToken = null;

        if ($request->user() === null && empty($guestToken)) {
            $guestToken     = Str::random(32);
            $newCookieToken = $guestToken;
        }

        $voterKey = $this->pollService->resolveVoterKey(
            $request->user()?->id,
            is_string($guestToken) ? $guestToken : null,
            $request->ip(),
        );

        try {
            $updatedPoll = $this->pollService->castScrimVote(
                $series,
                $poll,
                $request->toDTO($voterKey),
            );

            $response = response()->json([
                'message' => 'Your vote has been recorded!',
                'data'    => $updatedPoll,
            ]);

            if ($newCookieToken !== null) {
                $response->cookie(
                    PublicTournamentPollController::VOTER_COOKIE_NAME,
                    $newCookieToken,
                    60 * 24 * 90,
                    '/',
                    null,
                    false,
                    true,
                    false,
                    'lax',
                );
            }

            return $response;
        } catch (TournamentPollException $e) {
            $statusCode = match (true) {
                str_contains(strtolower($e->getMessage()), 'sign in') => 401,
                str_contains(strtolower($e->getMessage()), 'registered') => 403,
                default => 422,
            };

            return response()->json([
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }
}

