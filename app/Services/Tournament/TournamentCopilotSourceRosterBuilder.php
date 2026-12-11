<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;

final class TournamentCopilotSourceRosterBuilder
{
    public function __construct(
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @return array{teams_seed: list<array<string, mixed>>, warning: ?string, source_name: string, team_count: int, player_count: int}
     */
    public function build(Tournament $source, int $maxTeams, int $maxPlayersPerTeam): array
    {
        $teams = $this->teamRepository->getByTournament((int) $source->id);
        $assignments = $this->groupRepository->firstAssignmentsByTeamForTournament((int) $source->id);
        $seed = [];
        $playersTotal = 0;

        foreach ($teams as $team) {
            if (count($seed) >= $maxTeams) {
                break;
            }
            if (! $team instanceof Team) {
                continue;
            }

            $players = $this->mapPlayers($team, $maxPlayersPerTeam);
            $playersTotal += count($players);
            $assignment = $assignments[(int) $team->id] ?? null;

            $seed[] = [
                'name' => $this->values->clip($team->name, $this->values->limit('team_name'), 'Team'),
                'short_name' => $this->values->clip((string) ($team->short_name ?? ''), $this->values->limit('team_short_name'), '') ?: null,
                'players' => $players,
                'group_name' => is_array($assignment) ? ($assignment['group_name'] ?? null) : null,
                'stage_order' => is_array($assignment) ? (int) ($assignment['stage_order'] ?? 1) : 1,
                'round_number' => is_array($assignment) ? (int) ($assignment['round_number'] ?? 1) : 1,
                'seed' => is_array($assignment) ? ($assignment['seed'] ?? null) : null,
            ];
        }

        $warning = null;
        if ($seed === []) {
            $warning = "Found \"{$source->name}\" but it has no registered teams to copy yet.";
        } elseif (count($teams) > count($seed)) {
            $warning = "Copied {$source->name} roster capped at {$maxTeams} teams for your plan/tournament size.";
        }

        return [
            'teams_seed' => $seed,
            'warning' => $warning,
            'source_name' => (string) $source->name,
            'team_count' => count($seed),
            'player_count' => $playersTotal,
        ];
    }

    /**
     * @return list<array{name: string, game_uid: ?string, role: ?string}>
     */
    private function mapPlayers(Team $team, int $maxPlayersPerTeam): array
    {
        $players = [];
        foreach ($team->players as $player) {
            if (count($players) >= $maxPlayersPerTeam || ! $player instanceof Player) {
                continue;
            }

            $name = $this->values->clip($player->name, $this->values->limit('player_name'), '');
            if ($name === '') {
                continue;
            }

            $uid = is_string($player->game_uid) ? preg_replace('/\D+/', '', $player->game_uid) : '';
            $roleValue = $player->role instanceof \BackedEnum ? $player->role->value : $player->role;
            $role = is_string($roleValue) ? strtolower(trim($roleValue)) : null;

            $players[] = [
                'name' => $name,
                'game_uid' => is_string($uid) && strlen($uid) >= 2 && strlen($uid) <= 18 ? $uid : null,
                'role' => $role,
            ];
        }

        return $players;
    }
}
