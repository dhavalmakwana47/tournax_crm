<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\DTOs\Tournament\GenerateTournamentCopilotDTO;
use App\DTOs\Tournament\TournamentCopilotResultDTO;
use App\Enums\LeaderboardType;
use App\Enums\TournamentMode;
use App\Enums\TournamentType;
use App\Models\Game;
use Illuminate\Support\Collection;

final class TournamentCopilotBlueprintSanitizer
{
    public function __construct(
        private readonly TournamentCopilotScheduleNormalizer $schedule,
        private readonly TournamentCopilotStageNormalizer $stages,
        private readonly TournamentCopilotPointNormalizer $points,
        private readonly TournamentCopilotRosterNormalizer $roster,
        private readonly TournamentCopilotSyntheticRosterBuilder $syntheticRoster,
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int, Game>  $games
     */
    public function sanitize(
        array $payload,
        Collection $games,
        OrganizerPlanSummaryDTO $plan,
        GenerateTournamentCopilotDTO $dto,
    ): TournamentCopilotResultDTO {
        $warnings = [];
        $source = is_array($payload['tournament'] ?? null) ? $payload['tournament'] : [];
        $tournament = $this->tournament($source, $games, $plan, $dto, $warnings);
        $stageBlueprint = $this->stages->normalize($payload['stages_blueprint'] ?? [], $plan, $warnings);
        $pointSystem = $this->points->normalize(
            is_array($payload['point_system'] ?? null) ? $payload['point_system'] : [],
            $warnings,
        );
        $teamsSeed = $this->roster->normalize(
            $payload['teams_seed'] ?? [],
            (int) $tournament['max_teams'],
            (int) $tournament['max_players_per_team'],
            $plan,
            $warnings,
        );
        $teamsSeed = $this->syntheticRoster->ensure(
            $teamsSeed,
            $dto->prompt,
            $tournament,
            $stageBlueprint,
            $plan,
            $warnings,
        );
        $this->warnWhenCustomPointsLocked($plan, $warnings);

        return new TournamentCopilotResultDTO(
            tournament: $tournament,
            stagesBlueprint: $stageBlueprint,
            pointSystem: $pointSystem,
            teamsSeed: $teamsSeed,
            warnings: $this->mergeWarnings($warnings, $payload['warnings'] ?? []),
            keySource: 'system',
        );
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  Collection<int, Game>  $games
     * @param  list<string>  $warnings
     * @return array<string, mixed>
     */
    private function tournament(
        array $source,
        Collection $games,
        OrganizerPlanSummaryDTO $plan,
        GenerateTournamentCopilotDTO $dto,
        array &$warnings,
    ): array {
        $mode = $this->values->enumOr($source['mode'] ?? null, TournamentMode::class, TournamentMode::Squad->value);

        return [
            'game_id' => $this->matchGameId($games, $dto->gameId, $source['game_id'] ?? null, (string) ($source['game_name'] ?? ''), $dto->prompt),
            'name' => $this->values->clip($source['name'] ?? '', $this->values->limit('name'), 'Untitled Tournament'),
            'description' => $this->values->clip($source['description'] ?? '', $this->values->limit('description'), ''),
            'mode' => $mode,
            'tournament_type' => $this->values->enumOr($source['tournament_type'] ?? null, TournamentType::class, TournamentType::BattleRoyale->value),
            'max_teams' => $this->clampTeams($source['max_teams'] ?? null, $plan, $warnings),
            'max_players_per_team' => $this->playersForMode($mode, $source['max_players_per_team'] ?? null),
            ...$this->schedule->normalize(
                $source['registration_start'] ?? null,
                $source['registration_end'] ?? null,
                $source['start_date'] ?? null,
                $source['end_date'] ?? null,
                $dto->startDate,
            ),
            'check_in_enabled' => $this->values->boolean($source['check_in_enabled'] ?? false),
            'allow_substitute' => $this->values->boolean($source['allow_substitute'] ?? false),
            'auto_qualify' => $this->values->boolean($source['auto_qualify'] ?? false),
            'leaderboard_type' => $this->values->enumOr($source['leaderboard_type'] ?? null, LeaderboardType::class, LeaderboardType::Combined->value),
            'rules' => $this->values->clip($source['rules'] ?? '', $this->values->limit('rules'), $this->fallbackRules()),
        ];
    }

    /**
     * @param  list<string>  $warnings
     */
    private function clampTeams(mixed $requested, OrganizerPlanSummaryDTO $plan, array &$warnings): int
    {
        $teams = max($this->values->limit('min_teams'), (int) (is_numeric($requested) ? $requested : $this->values->limit('min_teams')));
        if ($plan->maxTeams === null || $teams <= $plan->maxTeams) {
            return $teams;
        }

        $warnings[] = "Your {$plan->planName} plan supports up to {$plan->maxTeams} teams per tournament. Requested {$teams} was reduced to {$plan->maxTeams}.";

        return $plan->maxTeams;
    }

    /**
     * @param  list<string>  $warnings
     */
    private function warnWhenCustomPointsLocked(OrganizerPlanSummaryDTO $plan, array &$warnings): void
    {
        if ($plan->allowCustomPointSystem) {
            return;
        }

        $warnings[] = "Custom point systems need Pro Organizer or Esports Suite. {$plan->planName} will keep the default scoring rules if you auto-create stages.";
    }

    /**
     * @param  list<string>  $warnings
     * @return list<string>
     */
    private function mergeWarnings(array $warnings, mixed $aiWarnings): array
    {
        if (is_array($aiWarnings)) {
            foreach ($aiWarnings as $warning) {
                if (is_string($warning) && trim($warning) !== '') {
                    $warnings[] = $this->values->clip($warning, $this->values->limit('warning_length'), '');
                }
            }
        }

        $unique = [];
        foreach ($warnings as $warning) {
            if ($warning !== '' && ! in_array($warning, $unique, true)) {
                $unique[] = $warning;
            }
        }

        return array_slice($unique, 0, $this->values->limit('max_warnings'));
    }

    /**
     * @param  Collection<int, Game>  $games
     */
    private function matchGameId(Collection $games, ?int $overrideId, mixed $aiGameId, string $gameName, string $prompt): ?int
    {
        $byId = [];
        foreach ($games as $game) {
            $byId[(int) $game->id] = $game;
        }

        if ($overrideId !== null && isset($byId[$overrideId])) {
            return $overrideId;
        }

        $aiId = is_numeric($aiGameId) ? (int) $aiGameId : 0;
        if (isset($byId[$aiId])) {
            return $aiId;
        }

        return $this->matchGameByText($byId, mb_strtolower(trim($gameName.' '.$prompt)));
    }

    /**
     * @param  array<int, Game>  $byId
     */
    private function matchGameByText(array $byId, string $haystack): ?int
    {
        uasort($byId, static fn (Game $a, Game $b): int => mb_strlen((string) $b->name) <=> mb_strlen((string) $a->name));

        foreach ($byId as $id => $game) {
            $name = mb_strtolower(trim((string) $game->name));
            $slug = mb_strtolower(trim((string) $game->slug));
            if (($name !== '' && str_contains($haystack, $name)) || ($slug !== '' && str_contains($haystack, $slug))) {
                return (int) $id;
            }
        }

        return null;
    }

    private function playersForMode(string $mode, mixed $requested): int
    {
        $fallback = match ($mode) {
            TournamentMode::Solo->value => 1,
            TournamentMode::Duo->value => 2,
            default => 4,
        };
        $value = is_numeric($requested) ? (int) $requested : $fallback;

        return max($this->values->limit('min_players_per_team'), min($this->values->limit('max_players_per_team'), $value));
    }

    private function fallbackRules(): string
    {
        return "1. Emulators, triggers, and unauthorized overlays are prohibited.\n"
            ."2. Check in before the lobby opens or the slot may be forfeited.\n"
            ."3. Teaming, stream sniping, and exploit abuse result in disqualification.\n"
            .'4. Tie-breakers: total points, then placement points, then total kills.';
    }
}
