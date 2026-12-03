<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Player\SaveSquadPresetDTO;
use App\Models\Player;
use App\Models\PlayerSquadPreset;
use App\Models\Team;
use Illuminate\Support\Collection;

interface PlayerSquadRepositoryInterface
{
    public function getTeamsForUser(int $userId): Collection;

    public function findTeamForUserOrFail(int $teamId, int $userId): Team;

    public function findPlayerInTeamOrFail(int $teamId, int $playerId): Player;

    public function issueClaimToken(Player $player, string $token): Player;

    public function findByClaimToken(string $token): ?Player;

    public function userAlreadyInTeam(int $teamId, int $userId): bool;

    public function claimPlayerSlot(Player $player, int $userId): Player;

    public function getPresetsForUser(int $userId): Collection;

    public function countPresetsForUser(int $userId): int;

    public function findPresetForUserOrFail(int $presetId, int $userId): PlayerSquadPreset;

    public function presetNameExistsForUser(int $userId, string $name, ?int $ignorePresetId = null): bool;

    public function createPreset(int $userId, SaveSquadPresetDTO $dto): PlayerSquadPreset;

    public function updatePreset(PlayerSquadPreset $preset, SaveSquadPresetDTO $dto): PlayerSquadPreset;

    public function deletePreset(PlayerSquadPreset $preset): void;

    public function getActiveGames(): Collection;
}

