<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ApiShowPlayerDashboardRequest;
use App\Services\Player\PlayerDashboardService;
use Illuminate\Http\JsonResponse;

class PlayerDashboardController extends Controller
{
    public function __construct(
        private readonly PlayerDashboardService $dashboardService,
    ) {}

    public function __invoke(ApiShowPlayerDashboardRequest $request): JsonResponse
    {
        $payload = $this->dashboardService->buildDashboard((int) $request->user()->id);
        $focusedTournamentId = (int) ($request->validated('tournament_id') ?? 0);

        $joined = array_map(
            fn (array $row): array => $this->joinedTournamentToApi($row),
            $payload['joinedTournaments'] ?? [],
        );

        $focusedTournament = null;
        if ($focusedTournamentId > 0) {
            $focusedTournament = collect($joined)
                ->first(static fn (array $row): bool => (int) ($row['id'] ?? 0) === $focusedTournamentId);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'kpis' => $this->kpisToApi($payload['kpis'] ?? []),
                'next_match' => isset($payload['nextMatch']) && is_array($payload['nextMatch'])
                    ? $this->nextMatchToApi($payload['nextMatch'])
                    : null,
                'joined_tournaments' => $joined,
                'focused_tournament_id' => $focusedTournamentId > 0 ? $focusedTournamentId : null,
                'focused_tournament' => $focusedTournament,
                'squads' => array_map(
                    fn (array $row): array => $this->squadToApi($row),
                    $payload['squads'] ?? [],
                ),
                'recent_applications' => array_map(
                    fn (array $row): array => $this->applicationToApi($row),
                    $payload['recentApplications'] ?? [],
                ),
                'game_profiles' => $payload['gameProfiles'] ?? [],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $kpis
     * @return array<string, mixed>
     */
    private function kpisToApi(array $kpis): array
    {
        return [
            'active_tournaments' => (int) ($kpis['activeTournaments'] ?? 0),
            'matches_played' => (int) ($kpis['matchesPlayed'] ?? 0),
            'total_kills' => (int) ($kpis['totalKills'] ?? 0),
            'total_damage' => (int) ($kpis['totalDamage'] ?? 0),
            'avg_finish' => $kpis['avgFinish'] ?? null,
            'pending_applications' => (int) ($kpis['pendingApplications'] ?? 0),
            'approved_applications' => (int) ($kpis['approvedApplications'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $match
     * @return array<string, mixed>
     */
    private function nextMatchToApi(array $match): array
    {
        $room = $match['roomAccess'] ?? [];
        $tournament = $match['tournament'] ?? null;

        return [
            'id' => $match['id'] ?? null,
            'name' => $match['name'] ?? null,
            'match_number' => $match['matchNumber'] ?? null,
            'map' => $match['map'] ?? null,
            'status' => $match['status'] ?? null,
            'scheduled_at' => $match['scheduledAt'] ?? null,
            'scheduled_label' => $match['scheduledLabel'] ?? null,
            'relative_time' => $match['relativeTime'] ?? null,
            'lobby_group' => $match['lobbyGroup'] ?? null,
            'round_name' => $match['roundName'] ?? null,
            'stage_name' => $match['stageName'] ?? null,
            'teams_count' => (int) ($match['teamsCount'] ?? 0),
            'team_id' => $match['teamId'] ?? null,
            'team_name' => $match['teamName'] ?? null,
            'team_short_name' => $match['teamShortName'] ?? null,
            'assigned_slot' => $match['assignedSlot'] ?? null,
            'assigned_lane' => $match['assignedLane'] ?? null,
            'room_access' => [
                'check_in_required' => (bool) ($room['checkInRequired'] ?? false),
                'entry_status' => $room['entryStatus'] ?? null,
                'is_checked_in' => (bool) ($room['isCheckedIn'] ?? false),
                'can_check_in' => (bool) ($room['canCheckIn'] ?? false),
                'room_published' => (bool) ($room['roomPublished'] ?? false),
                'can_view_room' => (bool) ($room['canViewRoom'] ?? false),
                'room_id' => $room['roomId'] ?? null,
                'room_password' => $room['roomPassword'] ?? null,
                'room_published_at' => $room['roomPublishedAt'] ?? null,
            ],
            'tournament' => is_array($tournament) ? [
                'id' => $tournament['id'] ?? null,
                'name' => $tournament['name'] ?? null,
                'slug' => $tournament['slug'] ?? null,
                'game' => $tournament['game'] ?? null,
                'mode' => $tournament['mode'] ?? null,
                'url' => $tournament['url'] ?? null,
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function joinedTournamentToApi(array $row): array
    {
        $standing = $row['standing'] ?? null;

        return [
            'id' => $row['id'] ?? null,
            'name' => $row['name'] ?? null,
            'slug' => $row['slug'] ?? null,
            'url' => $row['url'] ?? null,
            'game' => $row['game'] ?? null,
            'mode' => $row['mode'] ?? null,
            'status' => $row['status'] ?? null,
            'status_label' => $row['statusLabel'] ?? null,
            'team_id' => $row['teamId'] ?? null,
            'team_name' => $row['teamName'] ?? null,
            'team_short_name' => $row['teamShortName'] ?? null,
            'entry_status' => $row['entryStatus'] ?? null,
            'check_in_enabled' => (bool) ($row['checkInEnabled'] ?? false),
            'is_checked_in' => (bool) ($row['isCheckedIn'] ?? false),
            'can_check_in' => (bool) ($row['canCheckIn'] ?? false),
            'start_date' => $row['startDate'] ?? null,
            'standing' => is_array($standing) ? [
                'rank' => (int) ($standing['rank'] ?? 0),
                'points' => (int) ($standing['points'] ?? 0),
                'kills' => (int) ($standing['kills'] ?? 0),
                'wins' => (int) ($standing['wins'] ?? 0),
                'matches' => (int) ($standing['matches'] ?? 0),
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function squadToApi(array $row): array
    {
        return [
            'id' => $row['id'] ?? null,
            'name' => $row['name'] ?? null,
            'short_name' => $row['shortName'] ?? null,
            'country' => $row['country'] ?? null,
            'my_role' => $row['myRole'] ?? null,
            'my_ign' => $row['myIgn'] ?? null,
            'my_game_uid' => $row['myGameUid'] ?? null,
            'members' => array_map(static fn (array $member): array => [
                'id' => $member['id'] ?? null,
                'name' => $member['name'] ?? null,
                'game_uid' => $member['gameUid'] ?? null,
                'role' => $member['role'] ?? null,
                'status' => $member['status'] ?? null,
                'is_current_user' => (bool) ($member['isCurrentUser'] ?? false),
            ], $row['members'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function applicationToApi(array $row): array
    {
        return [
            'id' => $row['id'] ?? null,
            'reference_code' => $row['referenceCode'] ?? null,
            'team_name' => $row['teamName'] ?? null,
            'short_name' => $row['shortName'] ?? null,
            'country' => $row['country'] ?? null,
            'captain_name' => $row['captainName'] ?? null,
            'status' => $row['status'] ?? null,
            'status_label' => $row['statusLabel'] ?? null,
            'rejection_reason' => $row['rejectionReason'] ?? null,
            'submitted_at' => $row['createdAtFull'] ?? null,
            'is_registration_open' => (bool) ($row['isRegistrationOpen'] ?? false),
            'resubmit_url' => $row['resubmitUrl'] ?? null,
            'player_count' => (int) ($row['playerCount'] ?? 0),
            'approved_team' => isset($row['approvedTeam']) && is_array($row['approvedTeam']) ? [
                'id' => $row['approvedTeam']['id'] ?? null,
                'name' => $row['approvedTeam']['name'] ?? null,
                'short_name' => $row['approvedTeam']['shortName'] ?? null,
            ] : null,
            'tournament' => isset($row['tournament']) && is_array($row['tournament']) ? [
                'id' => $row['tournament']['id'] ?? null,
                'name' => $row['tournament']['name'] ?? null,
                'slug' => $row['tournament']['slug'] ?? null,
                'game' => $row['tournament']['game'] ?? null,
                'mode' => $row['tournament']['mode'] ?? null,
                'status' => $row['tournament']['status'] ?? null,
                'url' => $row['tournament']['url'] ?? null,
            ] : null,
        ];
    }
}
