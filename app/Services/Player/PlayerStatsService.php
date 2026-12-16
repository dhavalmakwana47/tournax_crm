<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Enums\AwardType;
use App\Enums\PlayerRole;
use App\Models\Award;
use App\Models\Game;
use App\Models\MatchResult;
use App\Models\PlayerGameProfile;
use App\Models\PlayerResult;
use App\Models\TournamentLeaderboard;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;

final readonly class PlayerStatsService
{
    public function __construct(
        private PlayerStatsRepositoryInterface $statsRepository,
    ) {}

    private const PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function buildStatsPage(
        int $userId,
        int $breakdownPage = 1,
        int $awardsPage = 1,
        int $historyPage = 1,
        int $perPage = self::PER_PAGE,
    ): array {
        $slots = $this->statsRepository->getPlayerSlotsForUser($userId);
        $playerIds = $slots->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        $teamIds = $slots->pluck('team_id')->filter()->unique()->map(fn ($id): int => (int) $id)->values()->all();

        $telemetry = $this->statsRepository->getCareerTelemetry($playerIds, $teamIds);
        $breakdownPaginator = $this->statsRepository->paginateTournamentBreakdown($teamIds, $breakdownPage, $perPage);
        $historyPaginator = $this->statsRepository->paginatePlayerMatchHistory($playerIds, $historyPage, $perPage);
        $awardsPaginator = $this->statsRepository->paginateAwardsForUser($playerIds, $teamIds, $awardsPage, $perPage);

        return [
            'telemetry'           => $this->formatTelemetry($telemetry),
            'tournamentBreakdown' => $this->formatTournamentBreakdown(collect($breakdownPaginator->items())),
            'recentMatches'       => $this->formatMatchHistory(collect($historyPaginator->items()), $teamIds),
            'awards'              => $this->formatAwards(collect($awardsPaginator->items())),
            'gameProfiles'        => $this->getGameProfilesPayload($userId),
            'games'               => $this->getGamesPayload(),
            'playerRoles'         => PlayerRole::options(),
            'pagination'          => [
                'breakdown' => $this->paginationMeta($breakdownPaginator),
                'awards'    => $this->paginationMeta($awardsPaginator),
                'history'   => $this->paginationMeta($historyPaginator),
            ],
        ];
    }

    /**
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}
     */
    private function paginationMeta(\Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getGameProfilesPayload(int $userId): array
    {
        return $this->statsRepository->getGameProfilesForUser($userId)
            ->map(fn (PlayerGameProfile $profile): array => [
                'id'             => $profile->id,
                'game_id'        => $profile->game_id,
                'game_name'      => $profile->game?->name ?? 'Game',
                'game_slug'      => $profile->game?->slug,
                'in_game_name'   => $profile->in_game_name,
                'game_uid'       => $profile->game_uid,
                'preferred_role' => $this->enumValue($profile->preferred_role) ?? PlayerRole::IGL->value,
                'updated_at'     => $profile->updated_at?->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string, slug: ?string}>
     */
    public function getGamesPayload(): array
    {
        return $this->statsRepository->getActiveGames()
            ->map(fn (Game $game): array => [
                'id'   => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
            ])
            ->values()
            ->all();
    }

    public function saveGameProfile(int $userId, UpsertGameProfileDTO $dto): PlayerGameProfile
    {
        return $this->statsRepository->upsertGameProfile($userId, $dto);
    }

    public function deleteGameProfile(int $userId, int $profileId): void
    {
        $this->statsRepository->deleteGameProfile($userId, $profileId);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function formatTelemetry(array $raw): array
    {
        $matches = (int) ($raw['total_matches'] ?? 0);
        $kills = (int) ($raw['total_kills'] ?? 0);

        return [
            'totalMatches'         => $matches,
            'totalKills'           => $kills,
            'totalDamage'          => (int) ($raw['total_damage'] ?? 0),
            'totalAssists'         => (int) ($raw['total_assists'] ?? 0),
            'totalHeadshots'       => (int) ($raw['total_headshots'] ?? 0),
            'killsPerMatch'        => $matches > 0 ? round($kills / $matches, 2) : 0.0,
            'chickenDinners'       => (int) ($raw['chicken_dinners'] ?? 0),
            'avgPlacement'         => $raw['avg_placement'],
            'mvpCount'             => (int) ($raw['mvp_count'] ?? 0),
            'bestTournamentFinish' => $raw['best_tournament_finish'],
        ];
    }

    /**
     * @param  Collection<int, TournamentLeaderboard>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatTournamentBreakdown(Collection $rows): array
    {
        return $rows
            ->filter(fn (TournamentLeaderboard $row): bool => $row->tournament !== null)
            ->map(function (TournamentLeaderboard $row): array {
                $tournament = $row->tournament;

                return [
                    'tournamentId'    => $tournament->id,
                    'tournamentName'  => $tournament->name,
                    'tournamentUrl'   => '/tournaments/'.$tournament->slug,
                    'game'            => $tournament->game?->name,
                    'mode'            => $this->enumValue($tournament->mode),
                    'status'          => $this->enumValue($tournament->status) ?? 'published',
                    'teamName'        => $row->team?->name ?? 'Squad',
                    'teamShortName'   => $row->team?->short_name,
                    'rank'            => (int) $row->rank,
                    'matches'         => (int) $row->matches,
                    'wins'            => (int) $row->wins,
                    'kills'           => (int) $row->kills,
                    'placementPoints' => (int) $row->placement_points,
                    'points'          => (int) $row->points,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, PlayerResult>  $history
     * @param  array<int, int>  $teamIds
     * @return array<int, array<string, mixed>>
     */
    private function formatMatchHistory(Collection $history, array $teamIds): array
    {
        if ($history->isEmpty()) {
            return [];
        }

        $matchIds = $history->pluck('match_id')->unique()->map(fn ($id): int => (int) $id)->values()->all();
        $teamResults = $this->statsRepository->getTeamMatchResults($matchIds, $teamIds)
            ->keyBy(fn (MatchResult $row): string => $row->match_id.'_'.$row->team_id);

        return $history->map(function (PlayerResult $row) use ($teamResults): array {
            $match = $row->match;
            $tournament = $match?->group?->round?->stage?->tournament;
            $teamResult = $teamResults->get($row->match_id.'_'.$row->team_id);

            return [
                'id'             => $row->id,
                'matchId'        => $row->match_id,
                'matchName'      => $match?->name ?: 'Match #'.($match?->match_number ?? $row->match_id),
                'map'            => $match?->map ?: 'TBD',
                'playedAt'       => ($match?->ended_at ?? $match?->scheduled_at)?->format('M d, Y') ?? 'Completed',
                'tournamentName' => $tournament?->name ?? 'Tournament',
                'tournamentUrl'  => $tournament?->slug ? '/tournaments/'.$tournament->slug : null,
                'game'           => $tournament?->game?->name,
                'teamName'       => $row->team?->name ?? 'Squad',
                'teamPlacement'  => $teamResult?->rank !== null ? (int) $teamResult->rank : null,
                'kills'          => (int) $row->kills,
                'assists'        => (int) $row->assists,
                'damage'         => (int) $row->damage,
                'headshots'      => (int) $row->headshots,
                'revives'        => (int) $row->revives,
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Award>  $awards
     * @return array<int, array<string, mixed>>
     */
    private function formatAwards(Collection $awards): array
    {
        return $awards->map(function (Award $award): array {
            $typeValue = $this->enumValue($award->award_type) ?? AwardType::MVP->value;

            return [
                'id'             => $award->id,
                'type'           => $typeValue,
                'label'          => match ($typeValue) {
                    AwardType::MVP->value        => 'Tournament MVP',
                    AwardType::KillLeader->value => 'Kill Leader',
                    AwardType::BestIGL->value    => 'Best IGL',
                    AwardType::Champion->value   => 'Champion',
                    AwardType::RunnerUp->value   => 'Runner-Up',
                    default                      => ucfirst($typeValue),
                },
                'value'          => $award->value,
                'tournamentName' => $award->tournament?->name ?? 'Tournament',
                'tournamentUrl'  => $award->tournament?->slug ? '/tournaments/'.$award->tournament->slug : null,
                'teamName'       => $award->team?->name,
            ];
        })->values()->all();
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

