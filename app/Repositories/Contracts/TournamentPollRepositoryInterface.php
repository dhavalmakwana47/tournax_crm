<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\PollStatus;
use App\Models\TournamentPoll;
use App\Models\TournamentPollOption;
use App\Models\TournamentPollVote;
use Illuminate\Support\Collection;

interface TournamentPollRepositoryInterface
{
    /**
     * @return Collection<int, TournamentPoll>
     */
    public function listByTournament(int $tournamentId): Collection;

    /**
     * @return Collection<int, TournamentPoll>
     */
    public function listByScrimSeries(int $seriesId): Collection;

    public function findByIdForTournament(int $pollId, int $tournamentId): ?TournamentPoll;

    public function findByIdForScrimSeries(int $pollId, int $seriesId): ?TournamentPoll;

    public function createPollWithOptions(array $pollAttributes, array $options): TournamentPoll;

    public function updatePollWithOptions(TournamentPoll $poll, array $pollAttributes, array $options): TournamentPoll;

    public function updateStatus(TournamentPoll $poll, PollStatus $status): TournamentPoll;

    public function deletePoll(TournamentPoll $poll): void;

    public function findOptionsForPoll(array $optionIds, int $pollId): Collection;

    /**
     * @param array<int, int> $pollIds
     * @return array<int, array<int, int>> Map of [poll_id => [option_id, ...]]
     */
    public function getVoterChoiceMap(array $pollIds, string $voterKey): array;

    public function hasVoterVoted(int $pollId, string $voterKey): bool;

    /**
     * @param Collection<int, TournamentPollOption> $options
     */
    public function recordVotes(TournamentPoll $poll, Collection $options, ?int $userId, string $voterKey): void;

    public function stageBelongsToTournament(int $stageId, int $tournamentId): bool;

    public function roundBelongsToTournament(int $roundId, int $tournamentId): bool;

    public function matchBelongsToTournament(int $matchId, int $tournamentId): bool;

    public function sessionBelongsToScrimSeries(int $sessionId, int $seriesId): bool;

    public function matchBelongsToScrimSeries(int $matchId, int $seriesId): bool;

    public function isUserParticipantInTournament(int $tournamentId, int $userId): bool;

    public function isUserParticipantInScrimSeries(int $seriesId, int $userId): bool;
}

