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
use App\Models\PlayerSquadPresetPlayer;
use App\Models\Team;
use App\Models\TournamentTeam;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class PlayerSquadService
{
    public function __construct(
        private PlayerSquadRepositoryInterface $squadRepository,
        private ?PlayerStatsService $playerStatsService = null,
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
            'playerRoles'  => PlayerRole::options(),
            'maxPresets'   => PlayerSquadPreset::MAX_PER_USER,
            'gameProfiles' => $this->playerStatsService?->getGameProfilesPayload($userId) ?? [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildTeamsPage(int $userId): array
    {
        return $this->formatTeams($this->squadRepository->getTeamsForUser($userId), $userId);
    }

    /**
     * Payload for "My Tournament Teams" (web + mobile).
     *
     * @return array{summary: array<string, int>, teams: list<array<string, mixed>>}
     */
    public function buildTournamentTeamsPage(int $userId): array
    {
        $teams = $this->buildTeamsPage($userId);
        $linkedMembers = 0;
        $unlinkedMembers = 0;
        $tournamentLinks = 0;
        $claimReady = 0;

        foreach ($teams as $team) {
            $tournamentLinks += count($team['tournaments'] ?? []);
            foreach ($team['members'] ?? [] as $member) {
                if (! empty($member['isLinked'])) {
                    $linkedMembers++;
                } else {
                    $unlinkedMembers++;
                    if (! empty($member['claimToken'])) {
                        $claimReady++;
                    }
                }
            }
        }

        return [
            'summary' => [
                'teams_count' => count($teams),
                'tournament_links' => $tournamentLinks,
                'linked_members' => $linkedMembers,
                'unlinked_members' => $unlinkedMembers,
                'claim_ready_slots' => $claimReady,
            ],
            'teams' => $teams,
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
                'players'       => $this->normalizePresetPlayers($preset),
            ];
        }

        foreach ($this->squadRepository->getTeamsForUser($userId) as $team) {
            $roster = $team->players
                ->filter(fn (Player $player): bool => trim((string) $player->name) !== '' && trim((string) $player->game_uid) !== '')
                ->map(fn (Player $player): array => [
                    'name'     => (string) $player->name,
                    'game_uid' => (string) $player->game_uid,
                    'role'          => (string) ($player->role?->value ?? $player->role ?? PlayerRole::Fragger->value),
                    'country'       => (string) ($player->country ?? ''),
                    'user_id'       => $player->user_id ? (int) $player->user_id : null,
                    'username'      => $player->relationLoaded('user') ? $player->user?->username : null,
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
        if ($this->squadRepository->countPresetsForUser($userId) >= PlayerSquadPreset::MAX_PER_USER) {
            throw ValidationException::withMessages([
                'name' => 'You can save a maximum of '.PlayerSquadPreset::MAX_PER_USER.' squad presets. Edit or delete an existing preset first.',
            ]);
        }

        $this->assertUniquePreset($userId, $dto);

        return $this->squadRepository->createPreset($userId, $dto);
    }

    public function updatePreset(int $userId, int $presetId, SaveSquadPresetDTO $dto): PlayerSquadPreset
    {
        $preset = $this->squadRepository->findPresetForUserOrFail($presetId, $userId);
        $this->assertUniquePreset($userId, $dto, (int) $preset->id);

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
                        'id'                    => $entry->tournament->id,
                        'name'                  => $entry->tournament->name,
                        'slug'                  => $entry->tournament->slug,
                        'url'                   => '/tournaments/'.$entry->tournament->slug,
                        'game'                  => $entry->tournament->game?->name,
                        'status'                => $this->enumValue($entry->tournament->status) ?? 'published',
                        'registration_status'   => $this->enumValue($entry->status) ?? (string) $entry->status,
                    ])
                    ->values()
                    ->all(),
                'members' => $team->players->map(fn (Player $player): array => [
                    'id'            => $player->id,
                    'userId'        => $player->user_id ? (int) $player->user_id : null,
                    'username'      => $player->relationLoaded('user') ? $player->user?->username : null,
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
            'players'       => $this->normalizePresetPlayers($preset),
            'updated_at'    => $preset->updated_at?->diffForHumans(),
        ])->values()->all();
    }

    private function assertUniquePreset(int $userId, SaveSquadPresetDTO $dto, ?int $ignorePresetId = null): void
    {
        if ($this->squadRepository->presetNameExistsForUser($userId, $dto->name, $ignorePresetId)) {
            throw ValidationException::withMessages([
                'name' => "A saved squad preset named '{$dto->name}' already exists.",
            ]);
        }

        $seenUids = [];
        $seenUserIds = [];
        foreach ($dto->players as $index => $player) {
            $uid = trim((string) ($player['game_uid'] ?? ''));
            if ($uid !== '') {
                if (isset($seenUids[$uid])) {
                    throw ValidationException::withMessages([
                        "players.{$index}.game_uid" => "Duplicate Game UID '{$uid}' in squad preset.",
                    ]);
                }

                $seenUids[$uid] = true;
            }

            $playerUserId = $player['user_id'] ?? null;
            if ($playerUserId !== null) {
                if (isset($seenUserIds[$playerUserId])) {
                    throw ValidationException::withMessages([
                        "players.{$index}.user_id" => 'Duplicate registered player selected in squad preset.',
                    ]);
                }

                $seenUserIds[$playerUserId] = true;
            }
        }
    }

    private function canManageTeamInvites(Team $team, int $userId): bool
    {
        if ((int) ($team->owner_id ?? 0) === $userId || (int) ($team->created_by ?? 0) === $userId) {
            return true;
        }

        $isLinkedMember = $team->players->contains(
            fn (Player $player): bool => (int) ($player->user_id ?? 0) === $userId
        );

        if (! $isLinkedMember) {
            return false;
        }

        $hasPlayerCaptain = $team->players->contains(
            fn (Player $player): bool => $player->user_id !== null
                && (
                    $player->role === PlayerRole::IGL
                    || (int) $player->user_id === (int) ($team->owner_id ?? 0)
                    || (int) $player->user_id === (int) ($team->created_by ?? 0)
                )
        );

        if (! $hasPlayerCaptain) {
            return true;
        }

        return $team->players->contains(
            fn (Player $player): bool => (int) ($player->user_id ?? 0) === $userId
                && $player->role === PlayerRole::IGL
        );
    }

    /**
     * @return array<int, array{user_id: ?int, username: ?string, name: string, game_uid: string, role: string, country: string}>
     */
    private function normalizePresetPlayers(PlayerSquadPreset $preset): array
    {
        $rawPlayers = $preset->relationLoaded('players')
            ? $preset->players
            : ($preset->getAttribute('players') ?? []);

        $normalized = [];

        foreach ($rawPlayers as $row) {
            if ($row instanceof PlayerSquadPresetPlayer) {
                $normalized[] = [
                    'user_id'  => $row->user_id ? (int) $row->user_id : null,
                    'username' => $row->relationLoaded('user') ? $row->user?->username : null,
                    'name'     => (string) $row->name,
                    'game_uid' => (string) $row->game_uid,
                    'role'     => (string) $row->role,
                    'country'  => (string) ($row->country ?? ''),
                ];

                continue;
            }

            if (! is_array($row)) {
                continue;
            }

            $rawUserId = $row['user_id'] ?? null;
            $normalized[] = [
                'user_id'  => $rawUserId !== null && $rawUserId !== '' ? (int) $rawUserId : null,
                'username' => isset($row['username']) ? (string) $row['username'] : null,
                'name'     => (string) ($row['name'] ?? ''),
                'game_uid' => (string) ($row['game_uid'] ?? ''),
                'role'     => (string) ($row['role'] ?? PlayerRole::Fragger->value),
                'country'  => (string) ($row['country'] ?? ''),
            ];
        }

        return $normalized;
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}

