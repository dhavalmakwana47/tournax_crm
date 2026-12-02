<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\GroupLeaderboard;
use App\Models\MatchResult;
use App\Models\PlayerResult;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;

final readonly class PlayerMatchesService
{
    public function __construct(
        private PlayerMatchesRepositoryInterface $matchesRepository,
        private MatchRoomVaultFormatter $roomVaultFormatter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildMatchesPage(int $userId): array
    {
        $teamIds = $this->matchesRepository->getTeamIdsForUser($userId);

        if ($teamIds === []) {
            return $this->emptyPayload();
        }

        $matches = $this->matchesRepository->getMatchesForTeams($teamIds);
        $groupIds = $matches->pluck('group_id')->filter()->unique()->map(fn ($id): int => (int) $id)->values()->all();
        $standings = $this->matchesRepository->getGroupStandingsForTeams($groupIds, $teamIds);
        $tournamentIds = $matches->map(fn (GameMatch $match): ?int => $match->group?->round?->stage?->tournament_id)
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
        $entries = $this->matchesRepository->getTournamentEntriesForTeams($tournamentIds, $teamIds);

        $standingsByKey = $standings->keyBy(
            fn (GroupLeaderboard $row): string => $row->group_id.'_'.$row->team_id
        );
        $entriesByKey = $entries->keyBy(
            fn (TournamentTeam $entry): string => $entry->tournament_id.'_'.$entry->team_id
        );

        $formatted = $matches->map(
            fn (GameMatch $match): array => $this->formatMatch($match, $standingsByKey, $entriesByKey, $userId)
        )->values();

        $liveMatches = $formatted->where('status', MatchStatus::Live->value)->values()->all();
        $upcomingMatches = $formatted->where('status', MatchStatus::Scheduled->value)
            ->sortBy('scheduledSortKey')
            ->values()
            ->all();
        $completedMatches = $formatted->where('status', MatchStatus::Completed->value)->values()->all();

        return [
            'summary' => [
                'liveCount'      => count($liveMatches),
                'upcomingCount'  => count($upcomingMatches),
                'completedCount' => count($completedMatches),
                'totalCount'     => $formatted->count(),
            ],
            'liveMatches'      => $liveMatches,
            'upcomingMatches'  => $upcomingMatches,
            'completedMatches' => $completedMatches,
            'allMatches'       => array_merge($liveMatches, $upcomingMatches, $completedMatches),
        ];
    }

    /**
     * @param  Collection<string, GroupLeaderboard>  $standingsByKey
     * @param  Collection<string, TournamentTeam>  $entriesByKey
     * @return array<string, mixed>
     */
    private function formatMatch(GameMatch $match, Collection $standingsByKey, Collection $entriesByKey, int $userId): array
    {
        $group = $match->group;
        $round = $group?->round;
        $stage = $round?->stage;
        $tournament = $stage?->tournament;
        $team = $match->teams->first();
        $status = $this->enumValue($match->status) ?? MatchStatus::Scheduled->value;
        $standing = $team !== null ? $standingsByKey->get($match->group_id.'_'.$team->id) : null;
        $entry = ($tournament !== null && $team !== null)
            ? $entriesByKey->get($tournament->id.'_'.$team->id)
            : null;
        $teamResult = $team !== null
            ? $match->results->first(fn (MatchResult $row): bool => (int) $row->team_id === (int) $team->id)
            : $match->results->first();

        $scheduledAt = $match->scheduled_at;

        return [
            'id'               => $match->id,
            'name'             => $match->name ?: 'Match #'.($match->match_number ?? $match->id),
            'matchNumber'      => $match->match_number,
            'map'              => $match->map ?: 'TBD',
            'status'           => $status,
            'isLive'           => $status === MatchStatus::Live->value,
            'isCompleted'      => $status === MatchStatus::Completed->value,
            'scheduledAt'      => $scheduledAt?->toIso8601String(),
            'scheduledSortKey' => $scheduledAt?->timestamp ?? PHP_INT_MAX,
            'scheduledLabel'   => $scheduledAt?->format('M d, Y · H:i') ?? 'Schedule TBD',
            'relativeTime'     => $status === MatchStatus::Live->value
                ? 'Live in progress'
                : $scheduledAt?->diffForHumans(),
            'teamsCount'       => (int) ($match->teams_count ?? 0),
            'hierarchy'        => [
                'stage' => $stage?->name ?? 'Stage',
                'round' => $round?->name ?? 'Round',
                'group' => $group?->name ?? 'Main Lobby',
            ],
            'team' => $team ? [
                'id'        => $team->id,
                'name'      => $team->name,
                'shortName' => $team->short_name,
                'slot'      => $team->pivot?->slot !== null ? (int) $team->pivot->slot : null,
                'lane'      => $team->pivot?->lane,
            ] : null,
            'tournament' => $tournament ? [
                'id'   => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'url'  => '/tournaments/'.$tournament->slug,
            ] : null,
            'roomAccess'    => $this->roomVaultFormatter->format($match, $tournament, $entry),
            'groupStanding' => $standing !== null ? [
                'rank'    => (int) $standing->rank,
                'points'  => (int) $standing->points,
                'kills'   => (int) $standing->kills,
                'wins'    => (int) $standing->wins,
                'matches' => (int) $standing->matches,
            ] : null,
            'scorecard' => $status === MatchStatus::Completed->value
                ? $this->formatScorecard($teamResult, $match->playerResults, $userId)
                : null,
        ];
    }

    /**
     * @param  Collection<int, PlayerResult>  $playerResults
     * @return array<string, mixed>
     */
    private function formatScorecard(?MatchResult $teamResult, Collection $playerResults, int $userId): array
    {
        return [
            'hasSummary'      => $teamResult !== null,
            'placement'       => $teamResult?->rank !== null ? (int) $teamResult->rank : null,
            'kills'           => (int) ($teamResult?->kills ?? $playerResults->sum('kills')),
            'placementPoints' => (int) ($teamResult?->placement_points ?? 0),
            'killPoints'      => (int) ($teamResult?->kill_points ?? 0),
            'bonusPoints'     => (int) ($teamResult?->bonus_points ?? 0),
            'penaltyPoints'   => (int) ($teamResult?->penalty_points ?? 0),
            'totalPoints'     => (int) ($teamResult?->total_points ?? 0),
            'players'         => $playerResults->map(function (PlayerResult $row) use ($userId): array {
                $player = $row->player;

                return [
                    'id'            => $row->id,
                    'name'          => $player?->name ?? 'Player',
                    'gameUid'       => $player?->game_uid,
                    'role'          => $this->enumValue($player?->role) ?? 'player',
                    'isCurrentUser' => (int) ($player?->user_id ?? 0) === $userId,
                    'kills'         => (int) $row->kills,
                    'assists'       => (int) $row->assists,
                    'damage'        => (int) $row->damage,
                    'headshots'     => (int) $row->headshots,
                    'revives'       => (int) $row->revives,
                ];
            })->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(): array
    {
        return [
            'summary' => [
                'liveCount'      => 0,
                'upcomingCount'  => 0,
                'completedCount' => 0,
                'totalCount'     => 0,
            ],
            'liveMatches'      => [],
            'upcomingMatches'  => [],
            'completedMatches' => [],
            'allMatches'       => [],
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

