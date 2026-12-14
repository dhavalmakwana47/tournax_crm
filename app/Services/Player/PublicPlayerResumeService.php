<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\PlayerRole;
use App\Exceptions\PublicPlayerNotFoundException;
use App\Models\Player;
use App\Models\User;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Collection;

final readonly class PublicPlayerResumeService
{
    public function __construct(
        private PlayerStatsRepositoryInterface $statsRepository,
        private PlayerStatsService $statsService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getByUsername(string $username): array
    {
        $user = $this->statsRepository->findPublicPlayerByUsername($username);
        if ($user === null) {
            throw new PublicPlayerNotFoundException("Player profile '@{$username}' was not found.");
        }

        $stats  = $this->statsService->buildStatsPage((int) $user->id);
        $slots  = $this->statsRepository->getPlayerSlotsForUser((int) $user->id);
        $squads = $this->formatPublicSquads($slots);

        $gameProfiles   = $stats['gameProfiles'] ?? [];
        $primaryProfile = $gameProfiles[0] ?? null;
        $firstSlot      = $slots->first();

        $primaryIgn = $primaryProfile['in_game_name']
            ?? $firstSlot?->name
            ?? $user->name;

        $primaryRoleValue = $primaryProfile['preferred_role']
            ?? $this->enumValue($firstSlot?->role)
            ?? PlayerRole::IGL->value;

        $roleEnum = PlayerRole::tryFrom((string) $primaryRoleValue);

        return [
            'player' => [
                'id'                 => $user->id,
                'name'               => $user->name,
                'username'           => $user->username,
                'avatar'             => $user->resolvedAvatarUrl(),
                'memberSince'        => $user->created_at?->format('M Y') ?? 'TournaX Competitor',
                'primaryIgn'         => $primaryIgn,
                'primaryGame'        => $primaryProfile['game_name'] ?? null,
                'primaryRole'        => $roleEnum?->value ?? (string) $primaryRoleValue,
                'primaryRoleLabel'   => $roleEnum?->label() ?? ucfirst((string) $primaryRoleValue),
                'verifiedGamesCount' => count($gameProfiles),
                'squadsCount'        => count($squads),
                'awardsCount'        => count($stats['awards'] ?? []),
            ],
            'resumeUrl'           => url('/players/'.$user->username),
            'squads'              => $squads,
            'telemetry'           => $stats['telemetry'],
            'awards'              => $stats['awards'],
            'gameProfiles'        => $gameProfiles,
            'tournamentBreakdown' => $stats['tournamentBreakdown'],
            'recentMatches'       => $stats['recentMatches'],
        ];
    }

    /**
     * @param  Collection<int, Player>  $slots
     * @return list<array<string, mixed>>
     */
    private function formatPublicSquads(Collection $slots): array
    {
        return $slots
            ->filter(static fn (Player $slot): bool => $slot->team !== null)
            ->unique('team_id')
            ->map(function (Player $slot): array {
                $team = $slot->team;
                $role = $this->enumValue($slot->role) ?? 'player';

                return [
                    'teamId'    => $team->id,
                    'name'      => $team->name,
                    'shortName' => $team->short_name,
                    'ign'       => $slot->name,
                    'role'      => $role,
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

