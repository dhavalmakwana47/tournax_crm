<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchStatus;
use App\Enums\ScrimBookingStatus;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\ScrimBooking;
use App\Models\Team;
use App\Models\TournamentLeaderboard;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerDashboardRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class PlayerDashboardService
{
    public function __construct(
        private PlayerDashboardRepositoryInterface $dashboardRepository,
        private TournamentParticipationRepositoryInterface $participationRepository,
        private PlayerParticipationRequestService $participationRequestService,
        private MatchRoomVaultFormatter $roomVaultFormatter,
        private ?PlayerStatsService $playerStatsService = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildDashboard(int $userId): array
    {
        $rosterEntries = $this->dashboardRepository->getPlayerRosterEntries($userId);
        $applications = $this->participationRepository->getByUser($userId);

        $playerIds = $rosterEntries->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $teamIds = $rosterEntries->pluck('team_id')
            ->merge($applications->pluck('approved_team_id'))
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $stats = $this->dashboardRepository->getPlayerAggregateStats($playerIds, $teamIds);
        $activeTournaments = $this->dashboardRepository->countActiveTournamentsForTeams($teamIds);
        $statusCounts = $this->participationRequestService->countStatuses($applications);

        $nextMatch = $this->dashboardRepository->getNextActionableMatch($teamIds);
        $joinedEntries = $this->dashboardRepository->getJoinedTournaments($teamIds);

        return [
            'kpis' => [
                'activeTournaments' => $activeTournaments,
                'matchesPlayed' => $stats['matches_played'],
                'totalKills' => $stats['total_kills'],
                'totalDamage' => $stats['total_damage'],
                'avgFinish' => $stats['avg_finish'],
                'pendingApplications' => $statusCounts['pending'],
                'approvedApplications' => $statusCounts['approved'],
            ],
            'nextMatch' => $nextMatch !== null ? $this->formatNextMatch($nextMatch, $joinedEntries) : null,
            'joinedTournaments' => $this->formatJoinedTournaments($joinedEntries, $teamIds),
            'squads' => $this->formatSquads($rosterEntries, $userId),
            'recentApplications' => $this->participationRequestService->formatCollection($applications, 5),
            'recentScrimBookings' => $this->formatRecentScrimBookings($userId, $teamIds, 5),
            'gameProfiles' => $this->playerStatsService?->getGameProfilesPayload($userId) ?? [],
        ];
    }

    /**
     * @param  array<int, int>  $teamIds
     * @return array<int, array<string, mixed>>
     */
    private function formatRecentScrimBookings(int $userId, array $teamIds, int $limit = 5): array
    {
        $ownedTeamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id')
            ->merge($teamIds)
            ->unique()
            ->values()
            ->all();

        return ScrimBooking::query()
            ->with(['team:id,name,short_name', 'session.series:id,name,slug', 'session.slotTemplate:id,label,start_time,end_time'])
            ->where(function ($q) use ($userId, $ownedTeamIds): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $ownedTeamIds);
            })
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->map(function (ScrimBooking $booking): array {
                $status = $this->enumValue($booking->status) ?? ScrimBookingStatus::Pending->value;

                return [
                    'id' => $booking->id,
                    'referenceCode' => $booking->reference_code,
                    'status' => $status,
                    'statusLabel' => Str::headline($status),
                    'teamName' => $booking->team?->name,
                    'seriesName' => $booking->session?->series?->name,
                    'slotLabel' => $booking->session?->slotTemplate?->displayLabel(),
                    'sessionDate' => $booking->session?->session_date?->format('M d'),
                    'url' => '/player/requests?type=scrims&ref='.urlencode((string) ($booking->reference_code ?: '')),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, TournamentTeam>  $joinedEntries
     * @return array<string, mixed>
     */
    private function formatNextMatch(GameMatch $match, Collection $joinedEntries): array
    {
        $tournament = $match->group?->round?->stage?->tournament;
        $scrimSession = $match->scrimSession;
        $scrimSeries = $scrimSession?->series;
        $isScrim = $match->isScrimMatch() && $scrimSeries !== null;
        $assignedTeam = $match->teams->first();
        $status = $this->enumValue($match->status) ?? MatchStatus::Scheduled->value;
        $scheduledAt = $match->scheduled_at ?? $scrimSession?->starts_at;
        $entry = ($tournament !== null && $assignedTeam !== null)
            ? $joinedEntries->first(
                fn (TournamentTeam $row): bool => (int) $row->tournament_id === (int) $tournament->id
                    && (int) $row->team_id === (int) $assignedTeam->id
            )
            : null;
        $slotLabel = $scrimSession?->slotTemplate?->displayLabel()
            ?? (\App\Support\TimeDisplay::time($scrimSession?->starts_at) ?? 'Scrim Slot');

        return [
            'id' => $match->id,
            'name' => $match->name ?: 'Match #'.($match->match_number ?? $match->id),
            'matchNumber' => $match->match_number,
            'map' => $match->map,
            'status' => $status,
            'isScrim' => $isScrim,
            'scheduledAt' => $scheduledAt?->toIso8601String(),
            'scheduledLabel' => $status === MatchStatus::Live->value
                ? 'Live Now'
                : (\App\Support\TimeDisplay::dateTimeShort($scheduledAt) ?? 'TBD'),
            'relativeTime' => $status === MatchStatus::Live->value
                ? 'In progress'
                : $scheduledAt?->diffForHumans(),
            'lobbyGroup' => $isScrim ? $slotLabel : $match->group?->name,
            'roundName' => $isScrim
                ? ($scrimSession?->session_date?->format('M d, Y') ?? 'Session')
                : $match->group?->round?->name,
            'stageName' => $isScrim ? 'Scrim' : $match->group?->round?->stage?->name,
            'teamsCount' => (int) ($match->teams_count ?? 0),
            'teamId' => $assignedTeam?->id,
            'teamName' => $assignedTeam?->name,
            'teamShortName' => $assignedTeam?->short_name,
            'assignedSlot' => $assignedTeam?->pivot?->slot !== null ? (int) $assignedTeam->pivot->slot : null,
            'assignedLane' => $assignedTeam?->pivot?->lane,
            'roomAccess' => $this->roomVaultFormatter->format($match, $tournament, $entry),
            'tournament' => $tournament ? [
                'id' => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'url' => '/tournaments/'.$tournament->slug,
            ] : ($isScrim ? [
                'id' => $scrimSeries->id,
                'name' => $scrimSeries->name,
                'slug' => $scrimSeries->slug,
                'game' => $scrimSeries->game?->name,
                'mode' => $this->enumValue($scrimSeries->mode),
                'url' => '/scrims/'.$scrimSeries->slug,
                'type' => 'scrim',
            ] : null),
        ];
    }

    /**
     * @param  Collection<int, TournamentTeam>  $joinedEntries
     * @param  array<int, int>  $teamIds
     * @return array<int, array<string, mixed>>
     */
    private function formatJoinedTournaments(Collection $joinedEntries, array $teamIds): array
    {
        if ($joinedEntries->isEmpty()) {
            return [];
        }

        $tournamentIds = $joinedEntries->pluck('tournament_id')->unique()->map(fn ($id): int => (int) $id)->values()->all();
        $standings = $this->dashboardRepository->getTournamentStandingsForTeams($tournamentIds, $teamIds);

        $standingsByKey = $standings->keyBy(
            fn (TournamentLeaderboard $row): string => $row->tournament_id.'_'.$row->team_id
        );

        return $joinedEntries
            ->filter(fn (TournamentTeam $entry): bool => $entry->tournament !== null)
            ->map(function (TournamentTeam $entry) use ($standingsByKey): array {
                $tournament = $entry->tournament;
                $standing = $standingsByKey->get($entry->tournament_id.'_'.$entry->team_id);
                $status = $this->enumValue($tournament->status) ?? 'published';
                $entryStatus = $this->enumValue($entry->status) ?? 'approved';
                $checkInEnabled = (bool) ($tournament->settings?->check_in_enabled ?? false);
                $isCheckedIn = $entryStatus === TournamentTeamStatus::CheckedIn->value;
                $canCheckIn = $checkInEnabled
                    && ! $isCheckedIn
                    && $entryStatus !== TournamentTeamStatus::Rejected->value
                    && in_array($status, [TournamentStatus::Published->value, TournamentStatus::Live->value], true);

                return [
                    'id' => $tournament->id,
                    'name' => $tournament->name,
                    'slug' => $tournament->slug,
                    'url' => '/tournaments/'.$tournament->slug,
                    'game' => $tournament->game?->name,
                    'mode' => $this->enumValue($tournament->mode),
                    'status' => $status,
                    'statusLabel' => Str::headline($status),
                    'teamId' => $entry->team_id,
                    'teamName' => $entry->team?->name ?? 'Assigned Squad',
                    'teamShortName' => $entry->team?->short_name,
                    'entryStatus' => $entryStatus,
                    'checkInEnabled' => $checkInEnabled,
                    'isCheckedIn' => $isCheckedIn,
                    'canCheckIn' => $canCheckIn,
                    'startDate' => $tournament->start_date?->format('M d, Y'),
                    'standing' => $standing !== null ? [
                        'rank' => (int) $standing->rank,
                        'points' => (int) $standing->points,
                        'kills' => (int) $standing->kills,
                        'wins' => (int) $standing->wins,
                        'matches' => (int) $standing->matches,
                    ] : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Player>  $rosterEntries
     * @return array<int, array<string, mixed>>
     */
    private function formatSquads(Collection $rosterEntries, int $userId): array
    {
        return $rosterEntries
            ->filter(fn (Player $player): bool => $player->team !== null)
            ->unique('team_id')
            ->map(function (Player $player) use ($userId): array {
                $team = $player->team;
                $members = $team->players->map(function (Player $member) use ($userId): array {
                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'gameUid' => $member->game_uid,
                        'role' => $this->enumValue($member->role) ?? 'player',
                        'status' => $this->enumValue($member->status) ?? 'active',
                        'isCurrentUser' => (int) ($member->user_id ?? 0) === $userId,
                    ];
                })->values()->all();

                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'shortName' => $team->short_name,
                    'country' => $team->country,
                    'myRole' => $this->enumValue($player->role) ?? 'player',
                    'myIgn' => $player->name,
                    'myGameUid' => $player->game_uid,
                    'members' => $members,
                ];
            })
            ->values()
            ->all();
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

