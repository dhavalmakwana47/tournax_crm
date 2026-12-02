<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentTeamStatus;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerCheckInRepositoryInterface;

class PlayerCheckInRepository implements PlayerCheckInRepositoryInterface
{
    public function findTournamentWithSettingsOrFail(int $tournamentId): Tournament
    {
        return Tournament::with('settings:id,tournament_id,check_in_enabled')
            ->findOrFail($tournamentId);
    }

    public function findEntryOrFail(int $tournamentId, int $teamId): TournamentTeam
    {
        return TournamentTeam::with('team:id,name,short_name')
            ->where('tournament_id', $tournamentId)
            ->where('team_id', $teamId)
            ->firstOrFail();
    }

    public function userCanManageTeamCheckIn(int $userId, int $teamId, int $tournamentId): bool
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

        $submittedApprovedRequest = TournamentParticipationRequest::query()
            ->where('tournament_id', $tournamentId)
            ->where('approved_team_id', $teamId)
            ->where('user_id', $userId)
            ->where('status', ParticipationRequestStatusEnum::Approved->value)
            ->exists();

        if ($submittedApprovedRequest) {
            return true;
        }

        return Player::query()
            ->where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function markCheckedIn(TournamentTeam $entry): TournamentTeam
    {
        $entry->update(['status' => TournamentTeamStatus::CheckedIn->value]);

        return $entry->fresh('team');
    }
}

