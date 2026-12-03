<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\Enums\GroupStatus;
use App\Enums\LeaderboardType;
use App\Enums\MatchStatus;
use App\Enums\PlayerRole;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Repositories\Contracts\GameRepositoryInterface;

class GetTournamentMetadataAction
{
    public function __construct(
        private readonly GameRepositoryInterface $gameRepository,
    ) {}
    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function handle(): array
    {
        return [
            'games' => $this->gameRepository->allActive()
                ->map(fn ($g) => ['id' => $g->id, 'name' => $g->name])
                ->values()
                ->all(),
            'modes' => array_map(
                fn (TournamentMode $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                    'default_max_players' => match ($e) {
                        TournamentMode::Solo => 1,
                        TournamentMode::Duo => 2,
                        TournamentMode::Squad => 4,
                    },
                    'icon' => match ($e) {
                        TournamentMode::Solo => 'bi-person',
                        TournamentMode::Duo => 'bi-people',
                        TournamentMode::Squad => 'bi-shield-shaded',
                    },
                    'description' => match ($e) {
                        TournamentMode::Solo => 'Individual competitors battle 1v1 or in solo battle royale.',
                        TournamentMode::Duo => 'Teams of 2 players competing together in dual rosters.',
                        TournamentMode::Squad => 'Standard 4-player team squads battling for supremacy.',
                    },
                ],
                TournamentMode::cases()
            ),
            'tournament_types' => array_map(
                fn (TournamentType $e) => [
                    'value' => $e->value,
                    'label' => str_replace('_', ' ', ucwords($e->value, '_')),
                    'icon' => match ($e) {
                        TournamentType::BattleRoyale => 'bi-crosshair',
                        TournamentType::Knockout => 'bi-diagram-3',
                        TournamentType::League => 'bi-table',
                        TournamentType::Swiss => 'bi-grid-3x3',
                    },
                    'description' => match ($e) {
                        TournamentType::BattleRoyale => 'Survival lobby with placement ranks and kill multipliers.',
                        TournamentType::Knockout => 'Single or double elimination bracket advancing winning teams.',
                        TournamentType::League => 'Round-robin points accumulation across multiple match rounds.',
                        TournamentType::Swiss => 'Balanced non-elimination format matching equal-score teams.',
                    },
                ],
                TournamentType::cases()
            ),
            'leaderboard_types' => array_map(
                fn (LeaderboardType $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                    'description' => match ($e) {
                        LeaderboardType::Points => 'Calculated strictly based on assigned placement rank points.',
                        LeaderboardType::Kills => 'Ranked primarily by individual and squad kill counts.',
                        LeaderboardType::Wins => 'Ranked by total match chicken dinners / victories.',
                        LeaderboardType::Combined => 'Standard esports aggregate: Placement Points + Kill Points.',
                    },
                ],
                LeaderboardType::cases()
            ),
            'statuses' => array_map(
                fn (TournamentStatus $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                ],
                [TournamentStatus::Draft, TournamentStatus::Published]
            ),
            'stage_types' => array_map(
                fn (StageType $e) => [
                    'value' => $e->value,
                    'label' => str_replace('_', ' ', ucwords($e->value, '_')),
                ],
                StageType::cases()
            ),
            'stage_statuses' => array_map(
                fn (StageStatus $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                ],
                StageStatus::cases()
            ),
            'round_statuses' => array_map(
                fn (RoundStatus $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                ],
                RoundStatus::cases()
            ),
            'group_statuses' => array_map(
                fn (GroupStatus $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                ],
                GroupStatus::cases()
            ),
            'match_statuses' => array_map(
                fn (MatchStatus $e) => [
                    'value' => $e->value,
                    'label' => ucfirst($e->value),
                ],
                MatchStatus::cases()
            ),
            'player_roles' => array_map(
                fn (PlayerRole $e) => [
                    'value' => $e->value,
                    'label' => match ($e) {
                        PlayerRole::IGL => 'In-Game Leader (IGL)',
                        default         => ucfirst($e->value),
                    },
                ],
                PlayerRole::cases()
            ),
        ];
    }
}
