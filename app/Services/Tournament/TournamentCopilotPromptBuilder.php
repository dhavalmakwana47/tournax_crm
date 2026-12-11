<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\DTOs\Tournament\GenerateTournamentCopilotDTO;
use App\Enums\LeaderboardType;
use App\Enums\PlayerRole;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentType;
use App\Models\Game;
use Illuminate\Support\Collection;

final class TournamentCopilotPromptBuilder
{
    /**
     * @param  Collection<int, Game>  $games
     * @param  list<array<string, mixed>>  $sourceTeams
     */
    public function build(
        GenerateTournamentCopilotDTO $dto,
        Collection $games,
        OrganizerPlanSummaryDTO $plan,
        array $sourceTeams = [],
        ?string $sourceTournamentName = null,
    ): string {
        return implode("\n\n", [
            $this->instructions($dto, $plan, $sourceTeams, $sourceTournamentName),
            'Active games (use game_id only from this list, or null): '.$this->gameCatalog($games),
            'Return ONLY JSON with this shape: '.$this->schema(),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $sourceTeams
     */
    private function instructions(
        GenerateTournamentCopilotDTO $dto,
        OrganizerPlanSummaryDTO $plan,
        array $sourceTeams,
        ?string $sourceTournamentName,
    ): string {
        $tone = $dto->tone?->value ?? 'competitive';
        $anchor = $dto->startDate ?? 'not provided; pick a realistic upcoming weekend evening';
        $teamCap = $plan->maxTeams === null ? 'unlimited' : (string) $plan->maxTeams;
        $stageCap = $plan->maxStagesPerTournament === null ? 'unlimited' : (string) $plan->maxStagesPerTournament;
        $roundCap = $plan->maxRoundsPerTournament === null ? 'unlimited' : (string) $plan->maxRoundsPerTournament;
        $bulk = $plan->allowBulkSeeding ? 'yes' : 'no';
        $playerRoles = implode('|', array_map(static fn (PlayerRole $role): string => $role->value, PlayerRole::cases()));

        $sourceBlock = $this->sourceRosterBlock($sourceTeams, $sourceTournamentName);

        return "You are TournaX Tournament Setup Copilot. Convert the organizer's plain-English brief into a playable tournament configuration.\n"
            ."Organizer plan: {$plan->planName}. Hard caps: max_teams={$teamCap}, max_stages={$stageCap}, max_rounds_total={$roundCap}, allow_bulk_group_distribution={$bulk}.\n"
            ."Tone: {$tone}. Anchor start date: {$anchor}.\n"
            ."If the brief exceeds a cap, clamp the numbers and add a short warning.\n"
            ."Dates must be YYYY-MM-DDTHH:mm and ordered registration_start <= registration_end <= start_date < end_date.\n"
            ."Enums must be exact. mode: {$this->values(TournamentMode::cases())}. tournament_type: {$this->values(TournamentType::cases())}. leaderboard_type: {$this->values(LeaderboardType::cases())}. stage_type: {$this->values(StageType::cases())}. player role: {$playerRoles}.\n"
            ."If the brief says copy/clone an existing TournaX tournament, TournaX will inject the real format and roster. Still return valid JSON; prefer the source stage/round/group counts and teams_seed exactly.\n"
            ."If the brief lists squads/players (or pasteable rosters), fill teams_seed with those exact names.\n"
            ."If the brief asks to generate/random/create/seed N teams (or distribute teams into groups), set tournament.max_teams to N (clamped to plan), configure stages/groups, and you may return teams_seed as [] — TournaX will invent placeholder squads and distribute them.\n"
            ."If the brief asks to split into groups (for example 4 groups of 16), set number_of_groups on the first round. When returning teams_seed, set group_name (Group A, Group B, ...) plus stage_order and round_number for the first stage/round.\n"
            ."If no roster is provided and the brief does not ask to generate teams, return teams_seed as []. game_uid must be digits only or null.\n"
            ."Rules must be a numbered plain-text ruleset for the chosen game. No markdown fences.\n"
            .$sourceBlock
            ."Organizer brief:\n{$dto->prompt}";
    }

    /**
     * @param  list<array<string, mixed>>  $sourceTeams
     */
    private function sourceRosterBlock(array $sourceTeams, ?string $sourceTournamentName): string
    {
        if ($sourceTeams === [] || $sourceTournamentName === null) {
            return '';
        }

        $lines = [];
        foreach (array_slice($sourceTeams, 0, 128) as $team) {
            $players = [];
            foreach ((array) ($team['players'] ?? []) as $player) {
                if (! is_array($player)) {
                    continue;
                }
                $label = (string) ($player['name'] ?? '');
                if ($label === '') {
                    continue;
                }
                if (! empty($player['role'])) {
                    $label .= ' ('.$player['role'].')';
                }
                $players[] = $label;
            }

            $group = ! empty($team['group_name']) ? ' -> '.$team['group_name'] : '';
            $lines[] = '- '.$team['name'].$group.($players !== [] ? ': '.implode(', ', $players) : '');
        }

        return "Source tournament to copy: {$sourceTournamentName}. Include ALL of these squads in teams_seed (preserve names/players; you may rebalance group_name if asked):\n"
            .implode("\n", $lines)."\n";
    }

    /**
     * @param  Collection<int, Game>  $games
     */
    private function gameCatalog(Collection $games): string
    {
        if ($games->isEmpty()) {
            return 'none';
        }

        return $games
            ->map(static fn ($game): string => ((int) $game->id).':'.(string) $game->name)
            ->implode(', ');
    }

    /**
     * @param  list<\BackedEnum>  $cases
     */
    private function values(array $cases): string
    {
        return implode('|', array_map(static fn (\BackedEnum $case): string => (string) $case->value, $cases));
    }

    private function schema(): string
    {
        return '{"tournament":{"game_id":null,"game_name":"","name":"","description":"","mode":"squad","tournament_type":"battle_royale","max_teams":16,"max_players_per_team":4,"registration_start":"","registration_end":"","start_date":"","end_date":"","check_in_enabled":false,"allow_substitute":false,"auto_qualify":false,"leaderboard_type":"combined","rules":"1. ..."},"stages_blueprint":[{"name":"Group Stage","stage_type":"qualifier","order":1,"rounds":[{"name":"Round 1","round_number":1,"number_of_groups":4,"matches_per_group":1}]}],"point_system":{"name":"PMGC Standard","kill_point":1,"placement_points":{"1":10,"2":6,"3":5,"4":4,"5":3,"6":2,"7":1,"8":1,"9":0,"10":0,"11":0,"12":0,"13":0,"14":0,"15":0,"16":0}},"teams_seed":[{"name":"Team Soul","short_name":"SOUL","players":[{"name":"RaZaOP","game_uid":null,"role":"igl"}],"group_name":"Group A","stage_order":1,"round_number":1,"seed":1}],"warnings":[]}';
    }
}
