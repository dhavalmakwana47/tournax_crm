<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\Enums\LeaderboardType;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentType;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Tournament;
use Illuminate\Support\Carbon;

final class TournamentCopilotSourceCloneBuilder
{
    public function __construct(
        private readonly TournamentCopilotSourceRosterBuilder $rosterBuilder,
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @return array{
     *   tournament: array<string, mixed>,
     *   stages_blueprint: list<array<string, mixed>>,
     *   point_system: array<string, mixed>,
     *   teams_seed: list<array<string, mixed>>,
     *   warning: ?string,
     *   source_name: string,
     *   team_count: int,
     *   player_count: int,
     *   stage_count: int,
     *   round_count: int
     * }
     */
    public function build(Tournament $source, int $maxTeams, int $maxPlayersPerTeam): array
    {
        $roster = $this->rosterBuilder->build($source, $maxTeams, $maxPlayersPerTeam);
        $stages = $this->stagesBlueprint($source);
        $roundCount = 0;
        foreach ($stages as $stage) {
            $roundCount += count($stage['rounds'] ?? []);
        }

        return [
            'tournament' => $this->tournamentFields($source, max($maxTeams, $roster['team_count'], 2)),
            'stages_blueprint' => $stages,
            'point_system' => $this->pointSystem($source),
            'teams_seed' => $roster['teams_seed'],
            'warning' => $roster['warning'],
            'source_name' => $roster['source_name'],
            'team_count' => $roster['team_count'],
            'player_count' => $roster['player_count'],
            'stage_count' => count($stages),
            'round_count' => $roundCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tournamentFields(Tournament $source, int $maxTeams): array
    {
        $settings = $source->settings;
        $mode = $source->mode instanceof TournamentMode ? $source->mode->value : (string) ($source->mode ?? TournamentMode::Squad->value);
        $type = $source->tournament_type instanceof TournamentType
            ? $source->tournament_type->value
            : (string) ($source->tournament_type ?? TournamentType::BattleRoyale->value);
        $leaderboard = $settings?->leaderboard_type instanceof LeaderboardType
            ? $settings->leaderboard_type->value
            : (string) ($settings?->leaderboard_type ?? LeaderboardType::Combined->value);

        return [
            'game_id' => $source->game_id !== null ? (int) $source->game_id : null,
            'game_name' => (string) ($source->game?->name ?? ''),
            'name' => $this->values->clip((string) $source->name, $this->values->limit('name'), 'Untitled Tournament'),
            'description' => $this->values->clip((string) ($source->description ?? ''), $this->values->limit('description'), ''),
            'mode' => $mode,
            'tournament_type' => $type,
            'max_teams' => max(2, $maxTeams),
            'max_players_per_team' => max(1, min(6, (int) ($source->max_players_per_team ?: 4))),
            'registration_start' => $this->formatDate($settings?->registration_start),
            'registration_end' => $this->formatDate($settings?->registration_end),
            'start_date' => $this->formatDate($source->start_date),
            'end_date' => $this->formatDate($source->end_date),
            'check_in_enabled' => (bool) ($settings?->check_in_enabled ?? false),
            'allow_substitute' => (bool) ($settings?->allow_substitute ?? false),
            'auto_qualify' => (bool) ($settings?->auto_qualify ?? false),
            'leaderboard_type' => $leaderboard,
            'rules' => $this->values->clip((string) ($settings?->rules ?? ''), $this->values->limit('rules'), ''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stagesBlueprint(Tournament $source): array
    {
        $stages = [];
        foreach ($source->stages as $stage) {
            if (! $stage instanceof Stage) {
                continue;
            }

            $rounds = [];
            foreach ($stage->rounds as $round) {
                if (! $round instanceof Round) {
                    continue;
                }
                $groups = $this->groupsForRound($round);
                $rounds[] = [
                    'name' => (string) $round->name,
                    'round_number' => (int) $round->round_number,
                    'number_of_groups' => max(count($groups), (int) ($round->number_of_groups ?: 1), 1),
                    'matches_per_group' => $this->matchesPerGroup($round),
                    'groups' => $groups,
                ];
            }

            if ($rounds === []) {
                continue;
            }

            $stages[] = [
                'name' => (string) $stage->name,
                'stage_type' => $stage->stage_type instanceof StageType
                    ? $stage->stage_type->value
                    : (string) ($stage->stage_type ?? StageType::Qualifier->value),
                'order' => (int) $stage->order,
                'rounds' => $rounds,
            ];
        }

        return $stages;
    }

    /**
     * @return list<array{name: string, display_order: int}>
     */
    private function groupsForRound(Round $round): array
    {
        $groups = [];
        foreach ($round->groups as $index => $group) {
            if (! $group instanceof Group) {
                continue;
            }
            $groups[] = [
                'name' => (string) $group->name,
                'display_order' => (int) ($group->display_order ?: ($index + 1)),
            ];
        }

        return $groups;
    }

    private function matchesPerGroup(Round $round): int
    {
        $counts = [];
        foreach ($round->groups as $group) {
            if ($group instanceof Group) {
                $counts[] = (int) $group->matches->count();
            }
        }

        if ($counts === []) {
            return 1;
        }

        return max(1, (int) max($counts));
    }

    /**
     * @return array{name: string, kill_point: float, placement_points: array<string, int>}
     */
    private function pointSystem(Tournament $source): array
    {
        foreach ($source->stages as $stage) {
            foreach ($stage->rounds as $round) {
                foreach ($round->groups as $group) {
                    $system = $group->pointSystems->first();
                    if ($system === null) {
                        continue;
                    }

                    $placements = [];
                    foreach ($system->rules as $rule) {
                        $placements[(string) ((int) $rule->placement)] = (int) $rule->placement_points;
                    }
                    for ($rank = 1; $rank <= 16; $rank++) {
                        $placements[(string) $rank] = $placements[(string) $rank] ?? 0;
                    }

                    return [
                        'name' => (string) ($system->name ?: 'Copied Point System'),
                        'kill_point' => (float) $system->kill_point,
                        'placement_points' => $placements,
                    ];
                }
            }
        }

        $defaults = [];
        foreach ((array) config('tournament_copilot.default_placement_points', []) as $rank => $points) {
            $defaults[(string) ((int) $rank)] = (int) $points;
        }

        return [
            'name' => 'PMGC Standard',
            'kill_point' => 1.0,
            'placement_points' => $defaults,
        ];
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d\TH:i');
        } catch (\Throwable) {
            return null;
        }
    }
}
