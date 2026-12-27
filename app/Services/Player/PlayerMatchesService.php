<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchStatus;
use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use App\Models\GameMatch;
use App\Models\GroupLeaderboard;
use App\Models\MatchResult;
use App\Models\MatchResultSubmission;
use App\Models\PlayerResult;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use App\Services\Tournament\MatchResultSubmissionService;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

final readonly class PlayerMatchesService
{
    public function __construct(
        private PlayerMatchesRepositoryInterface $matchesRepository,
        private MatchRoomVaultFormatter $roomVaultFormatter,
        private MatchResultSubmissionService $submissionService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildMatchesPage(
        int $userId,
        string $status = 'all',
        string $search = '',
        int $page = 1,
        int $perPage = 10,
        ?int $focusedMatchId = null,
        string $type = 'all',
        ?int $gameId = null,
        string $action = 'all',
        ?int $tournamentId = null,
    ): array {
        $teamIds = $this->matchesRepository->getTeamIdsForUser($userId);

        if ($teamIds === []) {
            return $this->emptyPayload();
        }

        $status = strtolower(trim($status));
        if (! in_array($status, ['all', 'live', 'upcoming', 'completed'], true)) {
            $status = 'all';
        }

        $type = strtolower(trim($type));
        if (! in_array($type, ['all', 'tournament', 'scrim'], true)) {
            $type = 'all';
        }

        $action = strtolower(trim($action));
        if (! in_array($action, ['all', 'check_in', 'room_ready', 'proof', 'dispute'], true)) {
            $action = 'all';
        }

        $gameId = ($gameId !== null && $gameId > 0) ? $gameId : null;
        $tournamentId = ($tournamentId !== null && $tournamentId > 0) ? $tournamentId : null;

        $paginator = $this->matchesRepository->paginateMatchesForTeams(
            $teamIds,
            $status,
            $search,
            $page,
            $perPage,
            $focusedMatchId,
            $type,
            $gameId,
            $action,
            $tournamentId,
        );

        /** @var Collection<int, GameMatch> $matches */
        $matches = Collection::make($paginator->items());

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
        $counts = $this->matchesRepository->countMatchesByStatusForTeams(
            $teamIds,
            $type,
            $gameId,
            $action,
            $search,
            $tournamentId,
        );

        return [
            'summary' => [
                'liveCount'      => $counts['live'],
                'upcomingCount'  => $counts['upcoming'],
                'completedCount' => $counts['completed'],
                'totalCount'     => $counts['total'],
            ],
            'matches'          => $formatted->all(),
            'liveMatches'      => $liveMatches,
            'upcomingMatches'  => $upcomingMatches,
            'completedMatches' => $completedMatches,
            'allMatches'       => $formatted->all(),
            'filterOptions'    => [
                'games' => $this->matchesRepository->getGameOptionsForTeams($teamIds),
                'types' => [
                    ['key' => 'all', 'label' => 'All types'],
                    ['key' => 'tournament', 'label' => 'Tournaments'],
                    ['key' => 'scrim', 'label' => 'Scrims'],
                ],
                'actions' => [
                    ['key' => 'all', 'label' => 'Any action'],
                    ['key' => 'check_in', 'label' => 'Needs check-in'],
                    ['key' => 'room_ready', 'label' => 'Room unlocked'],
                    ['key' => 'proof', 'label' => 'Can upload proof'],
                    ['key' => 'dispute', 'label' => 'Open dispute'],
                ],
            ],
            'pagination'       => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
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
        $scrimSession = $match->scrimSession;
        $scrimSeries = $scrimSession?->series;
        $isScrim = $match->isScrimMatch() && $scrimSeries !== null;
        $team = $match->teams->first();
        $status = $this->enumValue($match->status) ?? MatchStatus::Scheduled->value;
        $standing = $team !== null && $match->group_id !== null
            ? $standingsByKey->get($match->group_id.'_'.$team->id)
            : null;
        $entry = ($tournament !== null && $team !== null)
            ? $entriesByKey->get($tournament->id.'_'.$team->id)
            : null;
        $teamResult = $team !== null
            ? $match->results->first(fn (MatchResult $row): bool => (int) $row->team_id === (int) $team->id)
            : $match->results->first();

        $scheduledAt = $match->scheduled_at ?? $scrimSession?->starts_at;
        $slotLabel = $scrimSession?->slotTemplate?->displayLabel()
            ?? (\App\Support\TimeDisplay::time($scrimSession?->starts_at) ?? 'Scrim Slot');

        return [
            'id'               => $match->id,
            'name'             => $match->name ?: 'Match #'.($match->match_number ?? $match->id),
            'matchNumber'      => $match->match_number,
            'map'              => $match->map ?: 'TBD',
            'status'           => $status,
            'isLive'           => $status === MatchStatus::Live->value,
            'isCompleted'      => $status === MatchStatus::Completed->value,
            'isScrim'          => $isScrim,
            'scheduledAt'      => $scheduledAt?->toIso8601String(),
            'scheduledSortKey' => $scheduledAt?->timestamp ?? PHP_INT_MAX,
            'scheduledLabel'   => \App\Support\TimeDisplay::dateTime($scheduledAt) ?? 'Schedule TBD',
            'relativeTime'     => $status === MatchStatus::Live->value
                ? 'Live in progress'
                : $scheduledAt?->diffForHumans(),
            'teamsCount'       => (int) ($match->teams_count ?? 0),
            'hierarchy'        => $isScrim ? [
                'stage' => 'Scrim',
                'round' => $scrimSession?->session_date?->format('M d, Y') ?? 'Session',
                'group' => $slotLabel,
            ] : [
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
            ] : ($isScrim ? [
                'id'   => $scrimSeries->id,
                'name' => $scrimSeries->name,
                'slug' => $scrimSeries->slug,
                'game' => $scrimSeries->game?->name,
                'mode' => $this->enumValue($scrimSeries->mode),
                'url'  => '/scrims/'.$scrimSeries->slug,
                'type' => 'scrim',
            ] : null),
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
            'proofSubmission' => $this->formatProofSubmissionState($match, $team?->id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProofSubmissionState(GameMatch $match, ?int $teamId): array
    {
        $lockReason = $this->submissionService->resolveProofLockReason($match);
        $disk       = Storage::disk('public');

        $submissions = $match->relationLoaded('submissions')
            ? $match->submissions
                ->when($teamId !== null, fn (Collection $rows): Collection => $rows->where('team_id', $teamId))
                ->map(function (MatchResultSubmission $row) use ($disk): array {
                    $paths = is_array($row->image_paths) ? array_values($row->image_paths) : [];

                    return [
                        'id'            => $row->id,
                        'type'          => $this->enumValue($row->type) ?? MatchSubmissionType::Proof->value,
                        'status'        => $this->enumValue($row->status) ?? MatchSubmissionStatus::Pending->value,
                        'claimedRank'   => $row->claimed_rank,
                        'claimedKills'  => $row->claimed_kills,
                        'reason'        => $row->reason,
                        'organizerNote' => $row->organizer_note,
                        'submitterName' => $row->submittedBy?->name ?? $row->submittedBy?->username,
                        'reviewerName'  => $row->reviewer?->name,
                        'createdAt'     => \App\Support\TimeDisplay::dateTime($row->created_at),
                        'reviewedAt'    => \App\Support\TimeDisplay::dateTime($row->reviewed_at),
                        'images'        => array_map(
                            static fn (string $path, int $index): array => [
                                'index' => $index,
                                'url'   => $disk->url($path),
                            ],
                            $paths,
                            array_keys($paths),
                        ),
                    ];
                })
                ->values()
                ->all()
            : [];

        $hasPendingDispute = collect($submissions)->contains(
            static fn (array $item): bool => $item['type'] === MatchSubmissionType::Dispute->value
                && $item['status'] === MatchSubmissionStatus::Pending->value
        );

        return [
            'canSubmit'         => $lockReason === null && $teamId !== null,
            'lockReason'        => $lockReason,
            'hasPendingDispute' => $hasPendingDispute,
            'maxImages'         => MatchResultSubmissionService::MAX_IMAGES,
            'maxImageKb'        => MatchResultSubmissionService::MAX_IMAGE_KB,
            'submissions'       => $submissions,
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
            'matches'          => [],
            'liveMatches'      => [],
            'upcomingMatches'  => [],
            'completedMatches' => [],
            'allMatches'       => [],
            'filterOptions'    => [
                'games' => [],
                'types' => [
                    ['key' => 'all', 'label' => 'All types'],
                    ['key' => 'tournament', 'label' => 'Tournaments'],
                    ['key' => 'scrim', 'label' => 'Scrims'],
                ],
                'actions' => [
                    ['key' => 'all', 'label' => 'Any action'],
                    ['key' => 'check_in', 'label' => 'Needs check-in'],
                    ['key' => 'room_ready', 'label' => 'Room unlocked'],
                    ['key' => 'proof', 'label' => 'Can upload proof'],
                    ['key' => 'dispute', 'label' => 'Open dispute'],
                ],
            ],
            'pagination'       => [
                'current_page' => 1,
                'last_page'    => 1,
                'per_page'     => 10,
                'total'        => 0,
                'from'         => null,
                'to'           => null,
            ],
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

