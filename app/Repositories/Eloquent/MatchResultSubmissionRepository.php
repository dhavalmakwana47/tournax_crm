<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Enums\ParticipationRequestStatusEnum;
use App\Models\GameMatch;
use App\Models\MatchResultSubmission;
use App\Models\Player;
use App\Models\Team;
use App\Models\TournamentParticipationRequest;
use App\Repositories\Contracts\MatchResultSubmissionRepositoryInterface;
use Illuminate\Support\Collection;

class MatchResultSubmissionRepository implements MatchResultSubmissionRepositoryInterface
{
    public function findByIdWithRelations(int $submissionId): MatchResultSubmission
    {
        return MatchResultSubmission::with([
            'match.group.round.stage.tournament',
            'match.teams.players',
            'team:id,name,short_name',
            'submittedBy:id,name,username,email',
            'reviewer:id,name,username',
        ])->findOrFail($submissionId);
    }

    public function findMatchForSubmission(int $matchId): GameMatch
    {
        return GameMatch::with([
            'group:id,round_id,name,status',
            'group.round:id,stage_id,name,status',
            'group.round.stage:id,tournament_id,name,status',
            'group.round.stage.tournament:id,name,slug,status,created_by',
            'teams:id,name,short_name',
            'results:id,match_id,team_id,rank,kills,total_points',
        ])->findOrFail($matchId);
    }

    public function create(array $data): MatchResultSubmission
    {
        $submission = MatchResultSubmission::create($data);

        return $submission->fresh([
            'team:id,name,short_name',
            'submittedBy:id,name,username,avatar',
            'reviewer:id,name,username',
        ]);
    }

    public function update(MatchResultSubmission $submission, array $data): MatchResultSubmission
    {
        $submission->update($data);

        return $submission->fresh([
            'match.group.round.stage.tournament',
            'team:id,name,short_name',
            'submittedBy:id,name,username,avatar',
            'reviewer:id,name,username',
        ]);
    }

    public function userCanSubmitForTeam(int $userId, int $teamId, ?int $tournamentId): bool
    {
        $ownsTeam = Team::query()
            ->where('id', $teamId)
            ->where(function ($query) use ($userId): void {
                $query->where('owner_id', $userId)
                    ->orWhere('created_by', $userId);
            })
            ->exists();

        if ($ownsTeam) {
            return true;
        }

        if ($tournamentId !== null) {
            $submittedApprovedRequest = TournamentParticipationRequest::query()
                ->where('tournament_id', $tournamentId)
                ->where('approved_team_id', $teamId)
                ->where('user_id', $userId)
                ->where('status', ParticipationRequestStatusEnum::Approved->value)
                ->exists();

            if ($submittedApprovedRequest) {
                return true;
            }
        }

        return Player::query()
            ->where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function teamIsAssignedToMatch(GameMatch $match, int $teamId): bool
    {
        return $match->teams->contains(
            static fn ($team): bool => (int) $team->id === $teamId
        );
    }

    public function countPendingDisputesForTeamInMatch(int $matchId, int $teamId): int
    {
        return MatchResultSubmission::query()
            ->where('match_id', $matchId)
            ->where('team_id', $teamId)
            ->where('type', MatchSubmissionType::Dispute->value)
            ->where('status', MatchSubmissionStatus::Pending->value)
            ->count();
    }

    public function getForMatch(int $matchId): Collection
    {
        return MatchResultSubmission::query()
            ->where('match_id', $matchId)
            ->with([
                'team:id,name,short_name',
                'submittedBy:id,name,username,avatar',
                'reviewer:id,name,username',
            ])
            ->orderByDesc('created_at')
            ->get();
    }
}

