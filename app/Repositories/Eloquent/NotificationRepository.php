<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\TournamentTeamStatus;
use App\Models\GameMatch;
use App\Models\Notification;
use App\Models\Player;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class NotificationRepository implements NotificationRepositoryInterface
{
    public function create(array $attributes): Notification
    {
        return Notification::create($attributes);
    }

    public function getForUser(int $userId, int $limit = 15): Collection
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function paginateForUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function countUnreadForUser(int $userId): int
    {
        return (int) Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function markAsRead(int $userId, int $notificationId): void
    {
        Notification::query()
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAllAsRead(int $userId): void
    {
        Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function resolveUserIdsForTeams(array $teamIds, ?int $tournamentId = null): array
    {
        $cleanTeamIds = array_values(array_unique(array_filter(array_map('intval', $teamIds))));

        if ($cleanTeamIds === []) {
            return [];
        }

        $playerUserIds = Player::query()
            ->whereIn('team_id', $cleanTeamIds)
            ->whereNotNull('user_id')
            ->pluck('user_id');

        $captainUserIds = TournamentParticipationRequest::query()
            ->whereIn('approved_team_id', $cleanTeamIds)
            ->where('status', ParticipationRequestStatusEnum::Approved->value)
            ->when($tournamentId !== null, fn ($q) => $q->where('tournament_id', $tournamentId))
            ->whereNotNull('user_id')
            ->pluck('user_id');

        return $playerUserIds
            ->merge($captainUserIds)
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function resolveUserIdsForMatch(GameMatch $match, bool $checkedInOnly = false): array
    {
        $match->loadMissing(['teams:id', 'group.round.stage:id,tournament_id']);
        $tournamentId = $match->group?->round?->stage?->tournament_id;
        $teamIds = $match->teams->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();

        if ($teamIds === []) {
            return [];
        }

        if ($checkedInOnly && $tournamentId !== null) {
            $teamIds = TournamentTeam::query()
                ->where('tournament_id', $tournamentId)
                ->whereIn('team_id', $teamIds)
                ->where('status', TournamentTeamStatus::CheckedIn->value)
                ->pluck('team_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        $userIds = $this->resolveUserIdsForTeams($teamIds, $tournamentId);

        if ($match->isScrimMatch() && $match->scrim_session_id !== null) {
            $scrimBookerIds = \App\Models\ScrimBooking::query()
                ->where('scrim_session_id', $match->scrim_session_id)
                ->whereIn('team_id', $teamIds)
                ->where('status', \App\Enums\ScrimBookingStatus::Confirmed->value)
                ->whereNotNull('booked_by')
                ->pluck('booked_by')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $userIds = array_values(array_unique(array_merge($userIds, $scrimBookerIds)));
        }

        return $userIds;
    }
}

