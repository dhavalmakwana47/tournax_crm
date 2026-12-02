<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\DTOs\Player\ClaimPlayerSlotDTO;
use App\DTOs\Player\SaveSquadPresetDTO;
use App\Enums\PlayerRole;
use App\Exceptions\PlayerSlotClaimException;
use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerSquadPreset;
use App\Models\Team;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class PlayerSquadService
{
    public function __construct(
        private PlayerSquadRepositoryInterface $squadRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildSquadsPage(int $userId): array
    {
        $teams = $this->squadRepository->getTeamsForUser($userId);
        $presets = $this->squadRepository->getPresetsForUser($userId);
        $games = $this->squadRepository->getActiveGames();

        return [
            'teams'       => $this->formatTeams($teams, $userId),
            'presets'     => $this->formatPresets($presets),
            'games'       => $games->map(fn (Game $game): array => [
                'id'   => $game->id,
                'name' => $game->name,
                'slug' => $game->slug,
            ])->values()->all(),
            'playerRoles' => $this->roleOptions(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAutofillOptionsForRegistration(int $userId): array
    {
        $options = [];

        foreach ($this->squadRepository->getPresetsForUser($userId) as $preset) {
            $options[] = [
                'key'           => 'preset-'.$preset->id,
                'source'        => 'preset',
                'label'         => $preset->name.($preset->short_name ? " [{$preset->short_name}]" : '').' · Saved Preset',
                'team_name'     => $preset->name,
                'short_name'    => $preset->short_name ?? '',
                'country'       => $preset->country ?? '',
                'captain_name'  => $preset->captain_name ?? '',
                'captain_email' => $preset->captain_email ?? '',
                'captain_phone' => $preset->captain_phone ?? '',
                'is_default'    => (bool) $preset->is_default,
                'players'       => $this->normalizePresetPlayers((array) $preset->players),
            ];
        }

        foreach ($this->squadRepository->getTeamsForUser($userId) as $team) {
            $roster = $team->players
                ->filter(fn (Player $player): bool => trim((string) $player->name) !== '' && trim((string) $player->game_uid) !== '')
                ->map(fn (Player $player): array => [
                    'name'     => (string) $player->name,
                    'game_uid' => (string) $player->game_uid,
                    'role'     => $this->enumValue($player->role) ?? PlayerRole::Fragger->value,
                    'country'  => (string) ($player->country ?? ''),
                ])
                ->values()
                ->all();

            if ($roster === []) {
                continue;
            }

            $options[] = [
                'key'           => 'team-'.$team->id,
                'source'        => 'team',
                'label'         => $team->name.($team->short_name ? " [{$team->short_name}]" : '').' · Official Team',
                'team_name'     => $team->name,
                'short_name'    => $team->short_name ?? '',
                'country'       => $team->country ?? '',
                'captain_name'  => '',
                'captain_email' => '',
                'captain_phone' => '',
                'is_default'    => false,
                'players'       => $roster,
            ];
        }

        return $options;
    }

    public function savePreset(int $userId, SaveSquadPresetDTO $dto): PlayerSquadPreset
    {
        return $this->squadRepository->createPreset($userId, $dto);
    }

    public function updatePreset(int $userId, int $presetId, SaveSquadPresetDTO $dto): PlayerSquadPreset
    {
        $preset = $this->squadRepository->findPresetForUserOrFail($presetId, $userId);

        return $this->squadRepository->updatePreset($preset, $dto);
    }

    public function deletePreset(int $userId, int $presetId): void
    {
        $preset = $this->squadRepository->findPresetForUserOrFail($presetId, $userId);
        $this->squadRepository->deletePreset($preset);
    }

    public function claimSlot(int $userId, ClaimPlayerSlotDTO $dto): Player
    {
        $player = $this->squadRepository->findByClaimToken($dto->claimToken);

        if ($player === null) {
            throw new PlayerSlotClaimException('Invalid or expired claim code. Ask your captain or organizer for a fresh invite code.');
        }

        if ($player->user_id !== null) {
            throw new PlayerSlotClaimException('This roster slot has already been claimed.');
        }

        if ($this->squadRepository->userAlreadyInTeam((int) $player->team_id, $userId)) {
            throw new PlayerSlotClaimException('Your account is already linked to a roster slot in this squad.');
        }

        return $this->squadRepository->claimPlayerSlot($player, $userId);
    }

    public function generateInviteToken(int $userId, int $teamId, int $playerId): Player
    {
        $team = $this->squadRepository->findTeamForUserOrFail($teamId, $userId);

        if (! $this->canManageTeamInvites($team, $userId)) {
            throw new PlayerSlotClaimException('Only team owners or squad IGLs can generate teammate claim codes.');
        }

        $player = $this->squadRepository->findPlayerInTeamOrFail($team->id, $playerId);

        if ($player->user_id !== null) {
            throw new PlayerSlotClaimException('This player slot is already linked to a TournaX account.');
        }

        $token = 'TXC-'.Str::upper(Str::random(10));

        return $this->squadRepository->issueClaimToken($player, $token);
    }

    /**
     * @param  Collection<int, Team>  $teams
     * @return array<int, array<string, mixed>>
     */
    private function formatTeams(Collection $teams, int $userId): array
    {
        return $teams->map(function (Team $team) use ($userId): array {
            $canManage = $this->canManageTeamInvites($team, $userId);
            $mySlot = $team->players->first(fn (Player $player): bool => (int) ($player->user_id ?? 0) === $userId);

            return [
                'id'               => $team->id,
                'name'             => $team->name,
                'shortName'        => $team->short_name,
                'country'          => $team->country,
                'isOwner'          => (int) ($team->owner_id ?? 0) === $userId || (int) ($team->created_by ?? 0) === $userId,
                'canManageInvites' => $canManage,
                'myRole'           => $mySlot ? ($this->enumValue($mySlot->role) ?? 'player') : 'owner',
                'tournaments'      => $team->tournamentTeams
                    ->filter(fn (TournamentTeam $entry): bool => $entry->tournament !== null)
                    ->map(fn (TournamentTeam $entry): array => [
                        'name'   => $entry->tournament->name,
                        'slug'   => $entry->tournament->slug,
                        'url'    => '/tournaments/'.$entry->tournament->slug,
                        'game'   => $entry->tournament->game?->name,
                        'status' => $this->enumValue($entry->tournament->status) ?? 'published',
                    ])
                    ->values()
                    ->all(),
                'members' => $team->players->map(fn (Player $player): array => [
                    'id'            => $player->id,
                    'name'          => $player->name,
                    'gameUid'       => $player->game_uid,
                    'role'          => $this->enumValue($player->role) ?? 'player',
                    'status'        => $this->enumValue($player->status) ?? 'active',
                    'isLinked'      => $player->user_id !== null,
                    'isCurrentUser' => (int) ($player->user_id ?? 0) === $userId,
                    'claimToken'    => ($canManage && $player->user_id === null) ? $player->claim_token : null,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, PlayerSquadPreset>  $presets
     * @return array<int, array<string, mixed>>
     */
    private function formatPresets(Collection $presets): array
    {
        return $presets->map(fn (PlayerSquadPreset $preset): array => [
            'id'            => $preset->id,
            'name'          => $preset->name,
            'short_name'    => $preset->short_name,
            'country'       => $preset->country,
            'captain_name'  => $preset->captain_name,
            'captain_email' => $preset->captain_email,
            'captain_phone' => $preset->captain_phone,
            'game_id'       => $preset->game_id,
            'game_name'     => $preset->game?->name,
            'is_default'    => (bool) $preset->is_default,
            'players'       => $this->normalizePresetPlayers((array) $preset->players),
            'updated_at'    => $preset->updated_at?->diffForHumans(),
        ])->values()->all();
    }

    private function canManageTeamInvites(Team $team, int $userId): bool
    {
        if ((int) ($team->owner_id ?? 0) === $userId || (int) ($team->created_by ?? 0) === $userId) {
            return true;
        }

        return $team->players->contains(
            fn (Player $player): bool => (int) ($player->user_id ?? 0) === $userId
                && $player->role === PlayerRole::IGL
        );
    }

    /**
     * @param  array<int, mixed>  $rawPlayers
     * @return array<int, array{name: string, game_uid: string, role: string, country: string}>
     */
    private function normalizePresetPlayers(array $rawPlayers): array
    {
        $normalized = [];

        foreach ($rawPlayers as $row) {
            if (! is_array($row)) {
                continue;
            }

            $normalized[] = [
                'name'     => (string) ($row['name'] ?? ''),
                'game_uid' => (string) ($row['game_uid'] ?? ''),
                'role'     => (string) ($row['role'] ?? PlayerRole::Fragger->value),
                'country'  => (string) ($row['country'] ?? ''),
            ];
        }

        return $normalized;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function roleOptions(): array
    {
        return array_map(
            static fn (PlayerRole $role): array => [
                'value' => $role->value,
                'label' => $role === PlayerRole::IGL ? 'IGL (Captain)' : ucfirst($role->value),
            ],
            PlayerRole::cases(),
        );
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

