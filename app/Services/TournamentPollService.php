<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Tournament\CastPollVoteDTO;
use App\DTOs\Tournament\CreateTournamentPollDTO;
use App\DTOs\Tournament\UpdateTournamentPollDTO;
use App\Enums\PollScope;
use App\Enums\PollStatus;
use App\Enums\PollVoterScope;
use App\Exceptions\TournamentPollException;
use App\Http\Resources\Tournament\TournamentPollResource;
use App\Models\ScrimSeries;
use App\Models\Tournament;
use App\Models\TournamentPoll;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TournamentPollService
{
    public function __construct(
        private readonly TournamentPollRepositoryInterface $polls,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForOrganizer(Tournament $tournament): array
    {
        return $this->polls->listByTournament($tournament->id)
            ->map(static fn (TournamentPoll $poll): array => (new TournamentPollResource($poll))->resolve())
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForOrganizerScrim(ScrimSeries $series): array
    {
        return $this->polls->listByScrimSeries($series->id)
            ->map(static fn (TournamentPoll $poll): array => (new TournamentPollResource($poll))->resolve())
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForPublic(Tournament $tournament, ?int $userId, string $voterKey): array
    {
        $items = $this->polls->listByTournament($tournament->id);

        return $this->formatPollsForPublic(
            $items,
            $userId,
            $voterKey,
            fn (int $uid): bool => $this->polls->isUserParticipantInTournament($tournament->id, $uid),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForPublicScrim(ScrimSeries $series, ?int $userId, string $voterKey): array
    {
        $items = $this->polls->listByScrimSeries($series->id);

        return $this->formatPollsForPublic(
            $items,
            $userId,
            $voterKey,
            fn (int $uid): bool => $this->polls->isUserParticipantInScrimSeries($series->id, $uid),
        );
    }

    /**
     * @param callable(int): bool $isParticipantResolver
     * @return array<int, array<string, mixed>>
     */
    private function formatPollsForPublic(
        \Illuminate\Support\Collection $items,
        ?int $userId,
        string $voterKey,
        callable $isParticipantResolver
    ): array {
        $pollIds = $items->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $choiceMap = $this->polls->getVoterChoiceMap($pollIds, $voterKey);
        $isParticipant = $userId !== null && $items->contains(
            static fn (TournamentPoll $p): bool => $p->voter_scope === PollVoterScope::Participants
        )
            ? $isParticipantResolver($userId)
            : false;

        return $items
            ->map(function (TournamentPoll $poll) use ($userId, $choiceMap, $isParticipant): array {
                $userVotedOptionIds = $choiceMap[$poll->id] ?? [];
                [$canVote, $reason] = $this->evaluateEligibility(
                    $poll,
                    $userId,
                    $userVotedOptionIds,
                    $isParticipant,
                );

                return (new TournamentPollResource(
                    $poll,
                    $userVotedOptionIds,
                    $canVote,
                    $reason,
                ))->resolve();
            })
            ->values()
            ->all();
    }

    public function createPoll(Tournament $tournament, CreateTournamentPollDTO $dto): TournamentPoll
    {
        if ((int) $tournament->created_by !== $dto->organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $this->assertValidScopeTarget($tournament, $dto->scope, $dto->stageId, $dto->roundId, $dto->matchId);

        return DB::transaction(fn (): TournamentPoll => $this->polls->createPollWithOptions([
            'tournament_id' => $tournament->id,
            'stage_id' => $dto->stageId,
            'round_id' => $dto->roundId,
            'match_id' => $dto->matchId,
            'created_by' => $dto->organizerId,
            'title' => $dto->title,
            'description' => $dto->description,
            'scope' => $dto->scope,
            'voter_scope' => $dto->voterScope,
            'allow_multiple' => $dto->allowMultiple,
            'max_selections' => $dto->maxSelections,
            'status' => PollStatus::Active,
            'opens_at' => $dto->opensAt,
            'closes_at' => $dto->closesAt,
        ], $dto->options));
    }

    public function createScrimPoll(ScrimSeries $series, CreateTournamentPollDTO $dto): TournamentPoll
    {
        if ((int) $series->created_by !== $dto->organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $this->assertValidScrimScopeTarget($series, $dto->scope, $dto->scrimSessionId, $dto->matchId);

        return DB::transaction(fn (): TournamentPoll => $this->polls->createPollWithOptions([
            'tournament_id' => null,
            'scrim_series_id' => $series->id,
            'scrim_session_id' => $dto->scrimSessionId,
            'created_by' => $dto->organizerId,
            'title' => $dto->title,
            'description' => $dto->description,
            'scope' => $dto->scope,
            'voter_scope' => $dto->voterScope,
            'allow_multiple' => $dto->allowMultiple,
            'max_selections' => $dto->maxSelections,
            'status' => PollStatus::Active,
            'opens_at' => $dto->opensAt,
            'closes_at' => $dto->closesAt,
        ], $dto->options));
    }

    public function updatePoll(Tournament $tournament, int $pollId, UpdateTournamentPollDTO $dto): TournamentPoll
    {
        if ((int) $tournament->created_by !== $dto->organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForTournament($pollId, $tournament->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        $this->assertValidScopeTarget($tournament, $dto->scope, $dto->stageId, $dto->roundId, $dto->matchId);

        return DB::transaction(fn (): TournamentPoll => $this->polls->updatePollWithOptions($poll, [
            'stage_id' => $dto->stageId,
            'round_id' => $dto->roundId,
            'match_id' => $dto->matchId,
            'title' => $dto->title,
            'description' => $dto->description,
            'scope' => $dto->scope,
            'voter_scope' => $dto->voterScope,
            'allow_multiple' => $dto->allowMultiple,
            'max_selections' => $dto->maxSelections,
            'opens_at' => $dto->opensAt,
            'closes_at' => $dto->closesAt,
        ], $dto->options));
    }

    public function updateScrimPoll(ScrimSeries $series, int $pollId, UpdateTournamentPollDTO $dto): TournamentPoll
    {
        if ((int) $series->created_by !== $dto->organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForScrimSeries($pollId, $series->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        $this->assertValidScrimScopeTarget($series, $dto->scope, $dto->scrimSessionId, $dto->matchId);

        return DB::transaction(fn (): TournamentPoll => $this->polls->updatePollWithOptions($poll, [
            'scrim_session_id' => $dto->scrimSessionId,
            'match_id' => $dto->matchId,
            'title' => $dto->title,
            'description' => $dto->description,
            'scope' => $dto->scope,
            'voter_scope' => $dto->voterScope,
            'allow_multiple' => $dto->allowMultiple,
            'max_selections' => $dto->maxSelections,
            'opens_at' => $dto->opensAt,
            'closes_at' => $dto->closesAt,
        ], $dto->options));
    }

    public function toggleStatus(
        Tournament $tournament,
        int $pollId,
        PollStatus $status,
        int $organizerId
    ): TournamentPoll {
        if ((int) $tournament->created_by !== $organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForTournament($pollId, $tournament->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        return $this->polls->updateStatus($poll, $status);
    }

    public function deletePoll(Tournament $tournament, int $pollId, int $organizerId): void
    {
        if ((int) $tournament->created_by !== $organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForTournament($pollId, $tournament->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        $this->polls->deletePoll($poll);
    }

    public function toggleScrimStatus(
        ScrimSeries $series,
        int $pollId,
        PollStatus $status,
        int $organizerId
    ): TournamentPoll {
        if ((int) $series->created_by !== $organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForScrimSeries($pollId, $series->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        return $this->polls->updateStatus($poll, $status);
    }

    public function deleteScrimPoll(ScrimSeries $series, int $pollId, int $organizerId): void
    {
        if ((int) $series->created_by !== $organizerId) {
            throw TournamentPollException::unauthorized();
        }

        $poll = $this->polls->findByIdForScrimSeries($pollId, $series->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        $this->polls->deletePoll($poll);
    }

    /**
     * @return array<string, mixed>
     */
    public function castVote(Tournament $tournament, int $pollId, CastPollVoteDTO $dto): array
    {
        $poll = $this->polls->findByIdForTournament($pollId, $tournament->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        return $this->performCastVote(
            $poll,
            $dto,
            fn (int $uid): bool => $this->polls->isUserParticipantInTournament($tournament->id, $uid),
            fn (): ?TournamentPoll => $this->polls->findByIdForTournament($poll->id, $tournament->id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function castScrimVote(ScrimSeries $series, int $pollId, CastPollVoteDTO $dto): array
    {
        $poll = $this->polls->findByIdForScrimSeries($pollId, $series->id);
        if (! $poll) {
            throw TournamentPollException::notFound();
        }

        return $this->performCastVote(
            $poll,
            $dto,
            fn (int $uid): bool => $this->polls->isUserParticipantInScrimSeries($series->id, $uid),
            fn (): ?TournamentPoll => $this->polls->findByIdForScrimSeries($poll->id, $series->id),
        );
    }

    /**
     * @param callable(int): bool $isParticipantResolver
     * @param callable(): ?TournamentPoll $reloadPoll
     * @return array<string, mixed>
     */
    private function performCastVote(
        TournamentPoll $poll,
        CastPollVoteDTO $dto,
        callable $isParticipantResolver,
        callable $reloadPoll
    ): array {
        if (! $poll->isOpenForVoting()) {
            throw TournamentPollException::pollClosed();
        }

        if ($poll->voter_scope === PollVoterScope::Authenticated && $dto->userId === null) {
            throw TournamentPollException::loginRequired();
        }

        if ($poll->voter_scope === PollVoterScope::Participants) {
            if ($dto->userId === null) {
                throw TournamentPollException::loginRequired();
            }

            if (! $isParticipantResolver($dto->userId)) {
                throw TournamentPollException::participantsOnly();
            }
        }

        if ($this->polls->hasVoterVoted($poll->id, $dto->voterKey)) {
            throw TournamentPollException::alreadyVoted();
        }

        $optionIds = array_values(array_unique($dto->optionIds));

        if (! $poll->allow_multiple && count($optionIds) > 1) {
            throw TournamentPollException::multipleSelectionNotAllowed();
        }

        if ($poll->allow_multiple && $poll->max_selections !== null && count($optionIds) > $poll->max_selections) {
            throw TournamentPollException::maxSelectionsExceeded($poll->max_selections);
        }

        $options = $this->polls->findOptionsForPoll($optionIds, $poll->id);
        if ($options->count() !== count($optionIds)) {
            throw TournamentPollException::invalidOption();
        }

        try {
            DB::transaction(function () use ($poll, $options, $dto): void {
                $this->polls->recordVotes($poll, $options, $dto->userId, $dto->voterKey);
            });
        } catch (QueryException $e) {
            throw TournamentPollException::alreadyVoted();
        }

        $updatedPoll = $reloadPoll() ?? $poll;

        return (new TournamentPollResource(
            $updatedPoll,
            $optionIds,
            false,
            'You have already voted in this poll.',
        ))->resolve();
    }

    public function resolveVoterKey(?int $userId, ?string $guestToken, ?string $ipAddress): string
    {
        if ($userId !== null) {
            return "user:{$userId}";
        }

        if ($guestToken !== null && $guestToken !== '') {
            return 'guest:' . hash('sha256', $guestToken);
        }

        return 'ip:' . hash('sha256', (string) ($ipAddress ?: 'anonymous'));
    }

    private function assertValidScopeTarget(
        Tournament $tournament,
        PollScope $scope,
        ?int $stageId,
        ?int $roundId,
        ?int $matchId
    ): void {
        if ($scope === PollScope::Stage) {
            if ($stageId === null || ! $this->polls->stageBelongsToTournament($stageId, $tournament->id)) {
                throw TournamentPollException::invalidHierarchy('Selected stage does not belong to this tournament.');
            }
        }

        if ($scope === PollScope::Round) {
            if ($roundId === null || ! $this->polls->roundBelongsToTournament($roundId, $tournament->id)) {
                throw TournamentPollException::invalidHierarchy('Selected round does not belong to this tournament.');
            }
        }

        if ($scope === PollScope::Match) {
            if ($matchId === null || ! $this->polls->matchBelongsToTournament($matchId, $tournament->id)) {
                throw TournamentPollException::invalidHierarchy('Selected match does not belong to this tournament.');
            }
        }
    }

    private function assertValidScrimScopeTarget(
        ScrimSeries $series,
        PollScope $scope,
        ?int $scrimSessionId,
        ?int $matchId
    ): void {
        if ($scope === PollScope::ScrimSession) {
            if ($scrimSessionId === null || ! $this->polls->sessionBelongsToScrimSeries($scrimSessionId, $series->id)) {
                throw TournamentPollException::invalidHierarchy('Selected scrim slot session does not belong to this scrim series.');
            }
        }

        if ($scope === PollScope::Match) {
            if ($matchId === null || ! $this->polls->matchBelongsToScrimSeries($matchId, $series->id)) {
                throw TournamentPollException::invalidHierarchy('Selected match does not belong to this scrim series.');
            }
        }
    }

    /**
     * @param array<int, int> $userVotedOptionIds
     * @return array{0: bool, 1: string|null}
     */
    private function evaluateEligibility(
        TournamentPoll $poll,
        ?int $userId,
        array $userVotedOptionIds,
        bool $isParticipant
    ): array {
        if ($userVotedOptionIds !== []) {
            return [false, 'You have already voted in this poll.'];
        }

        if (! $poll->isOpenForVoting()) {
            return [false, 'Voting is closed for this poll.'];
        }

        if ($poll->voter_scope === PollVoterScope::Authenticated && $userId === null) {
            return [false, 'Sign in to vote in this poll.'];
        }

        if ($poll->voter_scope === PollVoterScope::Participants) {
            if ($userId === null) {
                return [false, 'Sign in as a registered tournament player to vote.'];
            }

            if (! $isParticipant) {
                return [false, 'Restricted to approved squad players in this tournament.'];
            }
        }

        return [true, null];
    }
}

