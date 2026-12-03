<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Player\SaveSquadPresetDTO;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerSquadPreset;
use App\Models\Team;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlayerSquadRepository implements PlayerSquadRepositoryInterface
{
    public function getTeamsForUser(int $userId): Collection
    {
        return Team::query()
            ->where(function ($query) use ($userId): void {
                $query->where('owner_id', $userId)
                    ->orWhere('created_by', $userId)
                    ->orWhereHas('players', fn ($playerQuery) => $playerQuery->where('user_id', $userId));
            })
            ->with([
                'players' => fn ($query) => $query
                    ->select('id', 'team_id', 'user_id', 'name', 'game_uid', 'role', 'country', 'status', 'claim_token', 'claimed_at')
                    ->with('user:id,name,username')
                    ->orderBy('role')
                    ->orderBy('id'),
                'tournamentTeams' => fn ($query) => $query
                    ->select('id', 'tournament_id', 'team_id', 'status')
                    ->with(['tournament:id,game_id,name,slug,status', 'tournament.game:id,name']),
            ])
            ->orderByDesc('id')
            ->get(['id', 'name', 'short_name', 'logo', 'country', 'owner_id', 'created_by']);
    }

    public function findTeamForUserOrFail(int $teamId, int $userId): Team
    {
        return Team::query()
            ->where('id', $teamId)
            ->where(function ($query) use ($userId): void {
                $query->where('owner_id', $userId)
                    ->orWhere('created_by', $userId)
                    ->orWhereHas('players', fn ($playerQuery) => $playerQuery->where('user_id', $userId));
            })
            ->with('players:id,team_id,user_id,role')
            ->firstOrFail();
    }

    public function findPlayerInTeamOrFail(int $teamId, int $playerId): Player
    {
        return Player::query()
            ->where('team_id', $teamId)
            ->where('id', $playerId)
            ->firstOrFail();
    }

    public function issueClaimToken(Player $player, string $token): Player
    {
        $player->update(['claim_token' => $token]);

        return $player->fresh();
    }

    public function findByClaimToken(string $token): ?Player
    {
        return Player::query()
            ->with('team:id,name,short_name')
            ->where('claim_token', $token)
            ->first();
    }

    public function userAlreadyInTeam(int $teamId, int $userId): bool
    {
        return Player::query()
            ->where('team_id', $teamId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function claimPlayerSlot(Player $player, int $userId): Player
    {
        $player->update([
            'user_id'     => $userId,
            'claimed_at'  => now(),
            'claim_token' => null,
        ]);

        return $player->fresh('team');
    }

    public function getPresetsForUser(int $userId): Collection
    {
        return PlayerSquadPreset::query()
            ->where('user_id', $userId)
            ->with([
                'game:id,name,slug',
                'players.user:id,name,username',
            ])
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->get();
    }

    public function countPresetsForUser(int $userId): int
    {
        return PlayerSquadPreset::query()
            ->where('user_id', $userId)
            ->count();
    }

    public function findPresetForUserOrFail(int $presetId, int $userId): PlayerSquadPreset
    {
        return PlayerSquadPreset::query()
            ->where('id', $presetId)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    public function presetNameExistsForUser(int $userId, string $name, ?int $ignorePresetId = null): bool
    {
        return PlayerSquadPreset::query()
            ->where('user_id', $userId)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($name))])
            ->when($ignorePresetId !== null, fn ($query) => $query->where('id', '!=', $ignorePresetId))
            ->exists();
    }

    public function createPreset(int $userId, SaveSquadPresetDTO $dto): PlayerSquadPreset
    {
        return DB::transaction(function () use ($userId, $dto): PlayerSquadPreset {
            if ($dto->isDefault) {
                $this->clearDefaultFlag($userId);
            }

            $preset = PlayerSquadPreset::create(array_merge(
                ['user_id' => $userId],
                $dto->toArray(),
            ));

            $preset->players()->createMany($dto->players);

            return $preset->fresh(['game', 'players.user']);
        });
    }

    public function updatePreset(PlayerSquadPreset $preset, SaveSquadPresetDTO $dto): PlayerSquadPreset
    {
        return DB::transaction(function () use ($preset, $dto): PlayerSquadPreset {
            if ($dto->isDefault) {
                $this->clearDefaultFlag((int) $preset->user_id, $preset->id);
            }

            $preset->update($dto->toArray());
            $preset->players()->delete();
            $preset->players()->createMany($dto->players);

            return $preset->fresh(['game', 'players.user']);
        });
    }

    public function deletePreset(PlayerSquadPreset $preset): void
    {
        $preset->delete();
    }

    public function getActiveGames(): Collection
    {
        return Game::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    private function clearDefaultFlag(int $userId, ?int $exceptId = null): void
    {
        PlayerSquadPreset::query()
            ->where('user_id', $userId)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->update(['is_default' => false]);
    }
}

