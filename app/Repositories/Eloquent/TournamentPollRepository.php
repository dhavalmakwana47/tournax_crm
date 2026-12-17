<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\PollStatus;
use App\Enums\ScrimBookingStatus;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\Round;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Models\Stage;
use App\Models\TournamentPoll;
use App\Models\TournamentPollOption;
use App\Models\TournamentPollVote;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use Illuminate\Support\Collection;

class TournamentPollRepository implements TournamentPollRepositoryInterface
{
    public function listByTournament(int $tournamentId): Collection
    {
        return TournamentPoll::query()
            ->where('tournament_id', $tournamentId)
            ->with($this->pollRelations())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function listByScrimSeries(int $seriesId): Collection
    {
        return TournamentPoll::query()
            ->where('scrim_series_id', $seriesId)
            ->with($this->pollRelations())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findByIdForTournament(int $pollId, int $tournamentId): ?TournamentPoll
    {
        return TournamentPoll::query()
            ->where('id', $pollId)
            ->where('tournament_id', $tournamentId)
            ->with($this->pollRelations())
            ->first();
    }

    public function findByIdForScrimSeries(int $pollId, int $seriesId): ?TournamentPoll
    {
        return TournamentPoll::query()
            ->where('id', $pollId)
            ->where('scrim_series_id', $seriesId)
            ->with($this->pollRelations())
            ->first();
    }

    /** @return array<int|string, mixed> */
    private function pollRelations(): array
    {
        return [
            'options' => static fn ($q) => $q->orderBy('display_order')->orderBy('id'),
            'options.team:id,name,short_name',
            'options.player:id,name',
            'stage:id,name',
            'round:id,name,round_number',
            'match:id,name,match_number,map',
            'scrimSession.slotTemplate',
        ];
    }

    private function reloadPoll(TournamentPoll $poll): TournamentPoll
    {
        if ($poll->scrim_series_id !== null) {
            return $this->findByIdForScrimSeries($poll->id, (int) $poll->scrim_series_id) ?? $poll->refresh();
        }

        return $this->findByIdForTournament($poll->id, (int) $poll->tournament_id) ?? $poll->refresh();
    }

    public function createPollWithOptions(array $pollAttributes, array $options): TournamentPoll
    {
        $poll = TournamentPoll::query()->create($pollAttributes);

        foreach ($options as $index => $option) {
            TournamentPollOption::query()->create([
                'poll_id' => $poll->id,
                'team_id' => $option['team_id'] ?? null,
                'player_id' => $option['player_id'] ?? null,
                'label' => $option['label'],
                'display_order' => $index,
                'votes_count' => 0,
            ]);
        }

        return $this->reloadPoll($poll);
    }

    public function updatePollWithOptions(TournamentPoll $poll, array $pollAttributes, array $options): TournamentPoll
    {
        $poll->update($pollAttributes);

        $existingOptions = TournamentPollOption::query()
            ->where('poll_id', $poll->id)
            ->get()
            ->keyBy('id');

        $retainedIds = [];

        foreach ($options as $index => $opt) {
            $optId = isset($opt['id']) ? (int) $opt['id'] : null;

            if ($optId !== null && $existingOptions->has($optId)) {
                $existingOptions->get($optId)->update([
                    'team_id' => $opt['team_id'] ?? null,
                    'player_id' => $opt['player_id'] ?? null,
                    'label' => $opt['label'],
                    'display_order' => $index,
                ]);
                $retainedIds[] = $optId;
            } else {
                $created = TournamentPollOption::query()->create([
                    'poll_id' => $poll->id,
                    'team_id' => $opt['team_id'] ?? null,
                    'player_id' => $opt['player_id'] ?? null,
                    'label' => $opt['label'],
                    'display_order' => $index,
                    'votes_count' => 0,
                ]);
                $retainedIds[] = $created->id;
            }
        }

        TournamentPollOption::query()
            ->where('poll_id', $poll->id)
            ->whereNotIn('id', $retainedIds)
            ->delete();

        return $this->reloadPoll($poll);
    }

    public function updateStatus(TournamentPoll $poll, PollStatus $status): TournamentPoll
    {
        $poll->update(['status' => $status]);

        return $this->reloadPoll($poll);
    }

    public function deletePoll(TournamentPoll $poll): void
    {
        $poll->delete();
    }

    public function findOptionsForPoll(array $optionIds, int $pollId): Collection
    {
        return TournamentPollOption::query()
            ->where('poll_id', $pollId)
            ->whereIn('id', $optionIds)
            ->get();
    }

    public function getVoterChoiceMap(array $pollIds, string $voterKey): array
    {
        if ($pollIds === [] || $voterKey === '') {
            return [];
        }

        $grouped = [];
        TournamentPollVote::query()
            ->whereIn('poll_id', $pollIds)
            ->where('voter_key', $voterKey)
            ->get(['poll_id', 'option_id'])
            ->each(static function ($vote) use (&$grouped): void {
                $grouped[(int) $vote->poll_id][] = (int) $vote->option_id;
            });

        return $grouped;
    }

    public function hasVoterVoted(int $pollId, string $voterKey): bool
    {
        return TournamentPollVote::query()
            ->where('poll_id', $pollId)
            ->where('voter_key', $voterKey)
            ->exists();
    }

    public function recordVotes(
        TournamentPoll $poll,
        Collection $options,
        ?int $userId,
        string $voterKey
    ): void {
        foreach ($options as $option) {
            TournamentPollVote::query()->create([
                'poll_id' => $poll->id,
                'option_id' => $option->id,
                'user_id' => $userId,
                'voter_key' => $voterKey,
            ]);
        }

        TournamentPollOption::query()
            ->whereIn('id', $options->pluck('id')->all())
            ->increment('votes_count');
    }

    public function stageBelongsToTournament(int $stageId, int $tournamentId): bool
    {
        return Stage::query()
            ->where('id', $stageId)
            ->where('tournament_id', $tournamentId)
            ->exists();
    }

    public function roundBelongsToTournament(int $roundId, int $tournamentId): bool
    {
        return Round::query()
            ->where('id', $roundId)
            ->whereHas('stage', static fn ($q) => $q->where('tournament_id', $tournamentId))
            ->exists();
    }

    public function matchBelongsToTournament(int $matchId, int $tournamentId): bool
    {
        return GameMatch::query()
            ->where('id', $matchId)
            ->whereHas('group.round.stage', static fn ($q) => $q->where('tournament_id', $tournamentId))
            ->exists();
    }

    public function isUserParticipantInTournament(int $tournamentId, int $userId): bool
    {
        return Player::query()
            ->where('user_id', $userId)
            ->whereHas('team.tournamentTeams', static fn ($q) => $q->where('tournament_id', $tournamentId))
            ->exists();
    }

    public function sessionBelongsToScrimSeries(int $sessionId, int $seriesId): bool
    {
        return ScrimSession::query()
            ->where('id', $sessionId)
            ->where('scrim_series_id', $seriesId)
            ->exists();
    }

    public function matchBelongsToScrimSeries(int $matchId, int $seriesId): bool
    {
        return GameMatch::query()
            ->where('id', $matchId)
            ->whereHas('scrimSession', static fn ($q) => $q->where('scrim_series_id', $seriesId))
            ->exists();
    }

    public function isUserParticipantInScrimSeries(int $seriesId, int $userId): bool
    {
        $isBooker = ScrimBooking::query()
            ->where('booked_by', $userId)
            ->where('status', ScrimBookingStatus::Confirmed->value)
            ->whereHas('session', static fn ($q) => $q->where('scrim_series_id', $seriesId))
            ->exists();

        if ($isBooker) {
            return true;
        }

        return Player::query()
            ->where('user_id', $userId)
            ->whereHas('team.scrimBookings', static fn ($q) => $q
                ->where('status', ScrimBookingStatus::Confirmed->value)
                ->whereHas('session', static fn ($sq) => $sq->where('scrim_series_id', $seriesId)))
            ->exists();
    }
}

