<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\DTOs\Player\UpsertGameProfileDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ApiDeleteGameProfileRequest;
use App\Http\Requests\Player\ApiUpsertGameProfileRequest;
use App\Models\PlayerGameProfile;
use App\Services\Player\PlayerStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerStatsController extends Controller
{
    public function __construct(
        private readonly PlayerStatsService $statsService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $payload = $this->statsService->buildStatsPage((int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'telemetry' => $this->telemetryToApi($payload['telemetry'] ?? []),
                'tournament_breakdown' => array_map(
                    fn (array $row): array => $this->tournamentBreakdownToApi($row),
                    $payload['tournamentBreakdown'] ?? [],
                ),
                'recent_matches' => array_map(
                    fn (array $row): array => $this->matchHistoryToApi($row),
                    $payload['recentMatches'] ?? [],
                ),
                'awards' => array_map(
                    fn (array $row): array => $this->awardToApi($row),
                    $payload['awards'] ?? [],
                ),
                'game_profiles' => $payload['gameProfiles'] ?? [],
                'games' => $payload['games'] ?? [],
                'player_roles' => $payload['playerRoles'] ?? [],
            ],
        ]);
    }

    public function upsertGameProfile(ApiUpsertGameProfileRequest $request): JsonResponse
    {
        $dto = UpsertGameProfileDTO::fromArray($request->validated());
        $saved = $this->statsService->saveGameProfile((int) $request->user()->id, $dto);
        $saved->loadMissing('game');

        $gameName = $saved->game?->name ?? 'Game';

        return response()->json([
            'success' => true,
            'message' => "Default {$gameName} UID ({$saved->game_uid}) saved to your player profile.",
            'data' => $this->formatGameProfile($saved),
        ]);
    }

    public function destroyGameProfile(ApiDeleteGameProfileRequest $request): JsonResponse
    {
        $profileId = (int) $request->validated('profile_id');
        $this->statsService->deleteGameProfile((int) $request->user()->id, $profileId);

        return response()->json([
            'success' => true,
            'message' => 'Saved Game UID removed.',
            'data' => [
                'profile_id' => $profileId,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $telemetry
     * @return array<string, mixed>
     */
    private function telemetryToApi(array $telemetry): array
    {
        return [
            'total_matches' => (int) ($telemetry['totalMatches'] ?? 0),
            'total_kills' => (int) ($telemetry['totalKills'] ?? 0),
            'total_damage' => (int) ($telemetry['totalDamage'] ?? 0),
            'total_assists' => (int) ($telemetry['totalAssists'] ?? 0),
            'total_headshots' => (int) ($telemetry['totalHeadshots'] ?? 0),
            'kills_per_match' => (float) ($telemetry['killsPerMatch'] ?? 0),
            'chicken_dinners' => (int) ($telemetry['chickenDinners'] ?? 0),
            'avg_placement' => $telemetry['avgPlacement'] ?? null,
            'mvp_count' => (int) ($telemetry['mvpCount'] ?? 0),
            'best_tournament_finish' => $telemetry['bestTournamentFinish'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function tournamentBreakdownToApi(array $row): array
    {
        return [
            'tournament_id' => $row['tournamentId'] ?? null,
            'tournament_name' => $row['tournamentName'] ?? null,
            'tournament_url' => $row['tournamentUrl'] ?? null,
            'game' => $row['game'] ?? null,
            'mode' => $row['mode'] ?? null,
            'status' => $row['status'] ?? null,
            'team_name' => $row['teamName'] ?? null,
            'team_short_name' => $row['teamShortName'] ?? null,
            'rank' => (int) ($row['rank'] ?? 0),
            'matches' => (int) ($row['matches'] ?? 0),
            'wins' => (int) ($row['wins'] ?? 0),
            'kills' => (int) ($row['kills'] ?? 0),
            'placement_points' => (int) ($row['placementPoints'] ?? 0),
            'points' => (int) ($row['points'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function matchHistoryToApi(array $row): array
    {
        return [
            'id' => $row['id'] ?? null,
            'match_id' => $row['matchId'] ?? null,
            'match_name' => $row['matchName'] ?? null,
            'map' => $row['map'] ?? null,
            'played_at' => $row['playedAt'] ?? null,
            'tournament_name' => $row['tournamentName'] ?? null,
            'tournament_url' => $row['tournamentUrl'] ?? null,
            'game' => $row['game'] ?? null,
            'team_name' => $row['teamName'] ?? null,
            'team_placement' => $row['teamPlacement'] ?? null,
            'kills' => (int) ($row['kills'] ?? 0),
            'assists' => (int) ($row['assists'] ?? 0),
            'damage' => (int) ($row['damage'] ?? 0),
            'headshots' => (int) ($row['headshots'] ?? 0),
            'revives' => (int) ($row['revives'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function awardToApi(array $row): array
    {
        return [
            'id' => $row['id'] ?? null,
            'type' => $row['type'] ?? null,
            'label' => $row['label'] ?? null,
            'value' => $row['value'] ?? null,
            'tournament_name' => $row['tournamentName'] ?? null,
            'tournament_url' => $row['tournamentUrl'] ?? null,
            'team_name' => $row['teamName'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatGameProfile(PlayerGameProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'game_id' => $profile->game_id,
            'game_name' => $profile->game?->name ?? 'Game',
            'game_slug' => $profile->game?->slug,
            'in_game_name' => $profile->in_game_name,
            'game_uid' => $profile->game_uid,
            'preferred_role' => $profile->preferred_role instanceof \BackedEnum
                ? (string) $profile->preferred_role->value
                : (string) ($profile->preferred_role ?? ''),
            'updated_at' => $profile->updated_at?->diffForHumans(),
        ];
    }
}
