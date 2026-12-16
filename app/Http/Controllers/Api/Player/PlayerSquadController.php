<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Player;

use App\DTOs\Player\ClaimPlayerSlotDTO;
use App\DTOs\Player\SaveSquadPresetDTO;
use App\Exceptions\PlayerSlotClaimException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Player\ApiClaimPlayerSlotRequest;
use App\Http\Requests\Player\ApiGenerateClaimTokenRequest;
use App\Http\Requests\Player\ApiSaveSquadPresetRequest;
use App\Http\Requests\Player\ApiUpdateSquadPresetRequest;
use App\Http\Requests\Player\DeleteSquadPresetRequest;
use App\Services\Player\PlayerSquadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlayerSquadController extends Controller
{
    public function __construct(
        private readonly PlayerSquadService $squadService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $payload = $this->squadService->buildSquadsPage((int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'teams' => $this->teamsToApi($payload['teams'] ?? []),
                'presets' => $payload['presets'] ?? [],
                'games' => $payload['games'] ?? [],
                'player_roles' => $payload['playerRoles'] ?? [],
                'max_presets' => $payload['maxPresets'] ?? 0,
                'game_profiles' => $payload['gameProfiles'] ?? [],
            ],
        ]);
    }

    public function teams(Request $request): JsonResponse
    {
        $payload = $this->squadService->buildTournamentTeamsPage((int) $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $payload['summary'],
                'teams' => $this->teamsToApi($payload['teams']),
            ],
        ]);
    }

    public function storePreset(ApiSaveSquadPresetRequest $request): JsonResponse
    {
        $preset = $this->squadService->savePreset(
            (int) $request->user()->id,
            SaveSquadPresetDTO::fromArray($request->validated()),
        );
        $preset->loadMissing(['game', 'players']);

        return response()->json([
            'success' => true,
            'message' => "Squad preset '{$preset->name}' saved.",
            'data' => $this->formatPreset($preset),
        ], 201);
    }

    public function updatePreset(ApiUpdateSquadPresetRequest $request): JsonResponse
    {
        $data = $request->validated();
        $preset = $this->squadService->updatePreset(
            (int) $request->user()->id,
            (int) $data['preset_id'],
            SaveSquadPresetDTO::fromArray($data),
        );
        $preset->loadMissing(['game', 'players']);

        return response()->json([
            'success' => true,
            'message' => "Squad preset '{$preset->name}' updated.",
            'data' => $this->formatPreset($preset),
        ]);
    }

    public function destroyPreset(DeleteSquadPresetRequest $request): JsonResponse
    {
        $presetId = (int) $request->validated('preset_id');
        $this->squadService->deletePreset((int) $request->user()->id, $presetId);

        return response()->json([
            'success' => true,
            'message' => 'Squad preset removed.',
        ]);
    }

    public function claimSlot(ApiClaimPlayerSlotRequest $request): JsonResponse
    {
        try {
            $claimed = $this->squadService->claimSlot(
                (int) $request->user()->id,
                ClaimPlayerSlotDTO::fromArray($request->validated()),
            );
        } catch (PlayerSlotClaimException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        $claimed->loadMissing(['team']);

        return response()->json([
            'success' => true,
            'message' => "Roster slot '{$claimed->name}' is now linked to your account.",
            'data' => [
                'player_id' => $claimed->id,
                'name' => $claimed->name,
                'game_uid' => $claimed->game_uid,
                'role' => $claimed->role?->value ?? $claimed->role,
                'team' => $claimed->team ? [
                    'id' => $claimed->team->id,
                    'name' => $claimed->team->name,
                    'short_name' => $claimed->team->short_name,
                ] : null,
            ],
        ]);
    }

    public function generateClaimToken(ApiGenerateClaimTokenRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $issued = $this->squadService->generateInviteToken(
                (int) $request->user()->id,
                (int) $data['team_id'],
                (int) $data['player_id'],
            );
        } catch (PlayerSlotClaimException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "Claim code {$issued->claim_token} is ready for {$issued->name}.",
            'data' => [
                'player_id' => $issued->id,
                'name' => $issued->name,
                'claim_token' => $issued->claim_token,
            ],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $teams
     * @return list<array<string, mixed>>
     */
    private function teamsToApi(array $teams): array
    {
        return array_map(function (array $team): array {
            return [
                'id' => $team['id'] ?? null,
                'name' => $team['name'] ?? null,
                'short_name' => $team['shortName'] ?? null,
                'country' => $team['country'] ?? null,
                'is_owner' => (bool) ($team['isOwner'] ?? false),
                'can_manage_invites' => (bool) ($team['canManageInvites'] ?? false),
                'my_role' => $team['myRole'] ?? null,
                'member_count' => count($team['members'] ?? []),
                'linked_member_count' => count(array_filter(
                    $team['members'] ?? [],
                    static fn (array $member): bool => ! empty($member['isLinked']),
                )),
                'tournaments' => array_map(static fn (array $row): array => [
                    'id' => $row['id'] ?? null,
                    'name' => $row['name'] ?? null,
                    'slug' => $row['slug'] ?? null,
                    'url' => $row['url'] ?? null,
                    'game' => $row['game'] ?? null,
                    'status' => $row['status'] ?? null,
                    'registration_status' => $row['registration_status'] ?? null,
                ], $team['tournaments'] ?? []),
                'members' => array_map(static fn (array $member): array => [
                    'id' => $member['id'] ?? null,
                    'user_id' => $member['userId'] ?? null,
                    'username' => $member['username'] ?? null,
                    'name' => $member['name'] ?? null,
                    'game_uid' => $member['gameUid'] ?? null,
                    'role' => $member['role'] ?? null,
                    'status' => $member['status'] ?? null,
                    'is_linked' => (bool) ($member['isLinked'] ?? false),
                    'is_current_user' => (bool) ($member['isCurrentUser'] ?? false),
                    'claim_token' => $member['claimToken'] ?? null,
                    'claim_url' => ! empty($member['claimToken'])
                        ? '/player/squads?claim='.$member['claimToken']
                        : null,
                ], $team['members'] ?? []),
            ];
        }, $teams);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPreset(\App\Models\PlayerSquadPreset $preset): array
    {
        return [
            'id' => $preset->id,
            'name' => $preset->name,
            'short_name' => $preset->short_name,
            'country' => $preset->country,
            'captain_name' => $preset->captain_name,
            'captain_email' => $preset->captain_email,
            'captain_phone' => $preset->captain_phone,
            'game_id' => $preset->game_id,
            'game_name' => $preset->game?->name,
            'is_default' => (bool) $preset->is_default,
            'players' => $preset->relationLoaded('players')
                ? $preset->players->map(static fn ($player): array => [
                    'user_id' => $player->user_id ? (int) $player->user_id : null,
                    'name' => $player->name,
                    'game_uid' => $player->game_uid,
                    'role' => $player->role?->value ?? $player->role,
                    'country' => $player->country,
                ])->values()->all()
                : [],
        ];
    }
}
