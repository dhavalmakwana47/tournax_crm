<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Enums\AwardType;
use App\Models\Award;
use App\Models\Game;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\PlayerGameProfile;
use App\Models\PlayerResult;
use App\Models\PlayerStatistic;
use App\Models\TournamentLeaderboard;
use App\Models\User;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PlayerStatsRepository implements PlayerStatsRepositoryInterface
{
    public function getPlayerSlotsForUser(int $userId): Collection
    {
        return Player::query()
            ->where('user_id', $userId)
            ->with('team:id,name,short_name')
            ->get(['id', 'team_id', 'user_id', 'name', 'game_uid', 'role']);
    }

    public function getCareerTelemetry(array $playerIds, array $teamIds): array
    {
        if ($playerIds === []) {
            return [
                'total_matches'          => 0,
                'total_kills'            => 0,
                'total_damage'           => 0,
                'total_assists'          => 0,
                'total_headshots'        => 0,
                'chicken_dinners'        => 0,
                'avg_placement'          => null,
                'mvp_count'              => 0,
                'best_tournament_finish' => $this->bestTournamentFinish($teamIds),
            ];
        }

        $resultAgg = PlayerResult::query()
            ->whereIn('player_id', $playerIds)
            ->selectRaw('COUNT(DISTINCT match_id) as total_matches')
            ->selectRaw('COALESCE(SUM(kills), 0) as total_kills')
            ->selectRaw('COALESCE(SUM(damage), 0) as total_damage')
            ->selectRaw('COALESCE(SUM(assists), 0) as total_assists')
            ->selectRaw('COALESCE(SUM(headshots), 0) as total_headshots')
            ->first();

        $totalMatches = (int) ($resultAgg?->total_matches ?? 0);
        $chickenDinners = 0;
        $avgPlacement = null;

        if ($totalMatches > 0 && $teamIds !== []) {
            $matchIds = PlayerResult::query()
                ->whereIn('player_id', $playerIds)
                ->distinct()
                ->pluck('match_id')
                ->all();

            $matchAgg = MatchResult::query()
                ->whereIn('team_id', $teamIds)
                ->whereIn('match_id', $matchIds)
                ->whereNotNull('rank')
                ->selectRaw('SUM(CASE WHEN `rank` = 1 THEN 1 ELSE 0 END) as chicken_dinners')
                ->selectRaw('AVG(`rank`) as avg_placement')
                ->first();

            $chickenDinners = (int) ($matchAgg?->chicken_dinners ?? 0);
            if ($matchAgg?->avg_placement !== null) {
                $avgPlacement = round((float) $matchAgg->avg_placement, 1);
            }
        }

        $statMvp = (int) PlayerStatistic::query()
            ->whereIn('player_id', $playerIds)
            ->sum('mvp_count');

        $awardMvp = (int) Award::query()
            ->whereIn('player_id', $playerIds)
            ->where('award_type', AwardType::MVP->value)
            ->count();

        return [
            'total_matches'          => $totalMatches,
            'total_kills'            => (int) ($resultAgg?->total_kills ?? 0),
            'total_damage'           => (int) ($resultAgg?->total_damage ?? 0),
            'total_assists'          => (int) ($resultAgg?->total_assists ?? 0),
            'total_headshots'        => (int) ($resultAgg?->total_headshots ?? 0),
            'chicken_dinners'        => $chickenDinners,
            'avg_placement'          => $avgPlacement,
            'mvp_count'              => max($statMvp, $awardMvp),
            'best_tournament_finish' => $this->bestTournamentFinish($teamIds),
        ];
    }

    public function getTournamentBreakdown(array $teamIds): Collection
    {
        if ($teamIds === []) {
            return collect();
        }

        return $this->tournamentBreakdownQuery($teamIds)
            ->get(['tournament_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank']);
    }

    public function paginateTournamentBreakdown(array $teamIds, int $page = 1, int $perPage = 10): LengthAwarePaginator
    {
        if ($teamIds === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->tournamentBreakdownQuery($teamIds)
            ->paginate(
                max(1, min(50, $perPage)),
                ['tournament_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank'],
                'b_page',
                max(1, $page),
            )
            ->withQueryString();
    }

    public function getRecentPlayerMatchHistory(array $playerIds, int $limit = 15): Collection
    {
        if ($playerIds === []) {
            return collect();
        }

        return $this->playerMatchHistoryQuery($playerIds)
            ->limit($limit)
            ->get();
    }

    public function paginatePlayerMatchHistory(array $playerIds, int $page = 1, int $perPage = 10): LengthAwarePaginator
    {
        if ($playerIds === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->playerMatchHistoryQuery($playerIds)
            ->paginate(max(1, min(50, $perPage)), ['*'], 'h_page', max(1, $page))
            ->withQueryString();
    }

    public function getTeamMatchResults(array $matchIds, array $teamIds): Collection
    {
        if ($matchIds === [] || $teamIds === []) {
            return collect();
        }

        return MatchResult::query()
            ->whereIn('match_id', $matchIds)
            ->whereIn('team_id', $teamIds)
            ->get(['match_id', 'team_id', 'rank', 'total_points', 'kills']);
    }

    public function getAwardsForUser(array $playerIds, array $teamIds): Collection
    {
        if ($playerIds === [] && $teamIds === []) {
            return collect();
        }

        return $this->awardsQuery($playerIds, $teamIds)->get();
    }

    public function paginateAwardsForUser(array $playerIds, array $teamIds, int $page = 1, int $perPage = 10): LengthAwarePaginator
    {
        if ($playerIds === [] && $teamIds === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, $page);
        }

        return $this->awardsQuery($playerIds, $teamIds)
            ->paginate(max(1, min(50, $perPage)), ['*'], 'a_page', max(1, $page))
            ->withQueryString();
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function tournamentBreakdownQuery(array $teamIds): \Illuminate\Database\Eloquent\Builder
    {
        return TournamentLeaderboard::query()
            ->whereIn('team_id', $teamIds)
            ->with([
                'tournament:id,game_id,name,slug,status,mode,start_date',
                'tournament.game:id,name,slug',
                'team:id,name,short_name',
            ])
            ->orderByDesc('tournament_id');
    }

    /**
     * @param  array<int, int>  $playerIds
     */
    private function playerMatchHistoryQuery(array $playerIds): \Illuminate\Database\Eloquent\Builder
    {
        return PlayerResult::query()
            ->whereIn('player_id', $playerIds)
            ->with([
                'match:id,group_id,match_number,name,map,scheduled_at,ended_at,status',
                'match.group:id,round_id,name',
                'match.group.round:id,stage_id,name',
                'match.group.round.stage:id,tournament_id,name',
                'match.group.round.stage.tournament:id,game_id,name,slug',
                'match.group.round.stage.tournament.game:id,name',
                'team:id,name,short_name',
            ])
            ->orderByDesc('match_id')
            ->orderByDesc('id');
    }

    /**
     * @param  array<int, int>  $playerIds
     * @param  array<int, int>  $teamIds
     */
    private function awardsQuery(array $playerIds, array $teamIds): \Illuminate\Database\Eloquent\Builder
    {
        return Award::query()
            ->where(function ($query) use ($playerIds, $teamIds): void {
                if ($playerIds !== []) {
                    $query->whereIn('player_id', $playerIds);
                }
                if ($teamIds !== []) {
                    $playerIds !== []
                        ? $query->orWhereIn('team_id', $teamIds)
                        : $query->whereIn('team_id', $teamIds);
                }
            })
            ->with(['tournament:id,name,slug', 'team:id,name,short_name', 'player:id,name'])
            ->orderByDesc('id');
    }

    public function getGameProfilesForUser(int $userId): Collection
    {
        return PlayerGameProfile::query()
            ->where('user_id', $userId)
            ->with('game:id,name,slug')
            ->orderBy('game_id')
            ->get();
    }

    public function getActiveGames(): Collection
    {
        return Game::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    public function upsertGameProfile(int $userId, UpsertGameProfileDTO $dto): PlayerGameProfile
    {
        $profile = PlayerGameProfile::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'game_id' => $dto->gameId,
            ],
            $dto->toAttributes(),
        );

        return $profile->fresh('game');
    }

    public function deleteGameProfile(int $userId, int $profileId): void
    {
        PlayerGameProfile::query()
            ->where('id', $profileId)
            ->where('user_id', $userId)
            ->firstOrFail()
            ->delete();
    }

    public function findPublicPlayerByUsername(string $username): ?User
    {
        $normalized = trim($username);
        if ($normalized === '') {
            return null;
        }

        return User::query()
            ->where('username', $normalized)
            ->where('status', User::STATUS_ACTIVE)
            ->first(['id', 'name', 'username', 'avatar', 'status', 'created_at', 'updated_at']);
    }

    public function getPublicPlayerResumesForSitemap(int $limit = 500): Collection
    {
        return User::query()
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->where('status', User::STATUS_ACTIVE)
            ->where(function ($query): void {
                $query->whereHas('gameProfiles')
                    ->orWhereHas('playerSlots');
            })
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get(['id', 'username', 'updated_at']);
    }

    /**
     * @param  array<int, int>  $teamIds
     */
    private function bestTournamentFinish(array $teamIds): ?int
    {
        if ($teamIds === []) {
            return null;
        }

        $minRank = TournamentLeaderboard::query()
            ->whereIn('team_id', $teamIds)
            ->whereNotNull('rank')
            ->where('rank', '>', 0)
            ->min('rank');

        return $minRank !== null ? (int) $minRank : null;
    }
}

