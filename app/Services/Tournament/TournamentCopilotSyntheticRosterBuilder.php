<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\Enums\PlayerRole;

final class TournamentCopilotSyntheticRosterBuilder
{
    private const ADJECTIVES = [
        'Alpha', 'Nova', 'Shadow', 'Iron', 'Crimson', 'Silent', 'Rapid', 'Ghost', 'Thunder', 'Frost',
        'Blaze', 'Prime', 'Apex', 'Storm', 'Cyber', 'Viper', 'Quantum', 'Neon', 'Obsidian', 'Solar',
        'Lunar', 'Rogue', 'Titan', 'Pulse', 'Aether', 'Nexus', 'Orbit', 'Pixel', 'Savage', 'Ultra',
    ];

    private const NOUNS = [
        'Squad', 'Force', 'Legion', 'Wolves', 'Knights', 'Raiders', 'Phoenix', 'Hunters', 'Unit', 'Crew',
        'Clan', 'Elite', 'Rangers', 'Strikers', 'Guardians', 'Outlaws', 'Kings', 'Reapers', 'Falcons', 'Dragons',
    ];

    private const PLAYER_PREFIXES = [
        'Ace', 'Blitz', 'Echo', 'Fox', 'Gyro', 'Hawk', 'Ivy', 'Jolt', 'Kite', 'Lynx',
        'Mako', 'Nyx', 'Orbit', 'Pike', 'Quill', 'Rift', 'Sage', 'Torque', 'Vex', 'Wisp',
        'Xeno', 'Yarn', 'Zero', 'Bolt', 'Crest', 'Drift', 'Ember', 'Flare', 'Glitch', 'Hex',
    ];

    public function __construct(
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $existing
     * @param  array<string, mixed>  $tournament
     * @param  list<array<string, mixed>>  $stagesBlueprint
     * @param  list<string>  $warnings
     * @return list<array<string, mixed>>
     */
    public function ensure(
        array $existing,
        string $prompt,
        array $tournament,
        array $stagesBlueprint,
        OrganizerPlanSummaryDTO $plan,
        array &$warnings,
    ): array {
        if (! $this->wantsGeneratedRoster($prompt)) {
            return $existing;
        }

        $maxTeams = max(2, (int) ($tournament['max_teams'] ?? 2));
        $maxPlayers = max(1, (int) ($tournament['max_players_per_team'] ?? 4));
        $requested = $this->requestedTeamCount($prompt, $maxTeams);
        $target = min($requested, $maxTeams);

        if ($requested > $maxTeams) {
            $warnings[] = "Requested {$requested} generated teams; capped at {$maxTeams} for this tournament/plan.";
        }

        $teams = $existing;
        if (count($teams) < $target) {
            $teams = array_merge(
                $teams,
                $this->buildTeams($target - count($teams), $maxPlayers, count($teams)),
            );
            $warnings[] = "Generated {$target} placeholder squads with {$maxPlayers} player(s) each from your prompt.";
        }

        if ($this->wantsDistribution($prompt) || $this->hasGroupSlots($stagesBlueprint)) {
            $teams = $this->distribute($teams, $stagesBlueprint, $plan, $warnings);
        }

        return array_slice(array_values($teams), 0, $maxTeams);
    }

    public function wantsGeneratedRoster(string $prompt): bool
    {
        $haystack = mb_strtolower($prompt);

        return (bool) preg_match(
            '/\b(generate|random|dummy|placeholder|fake|auto[- ]?seed|create|make|fill|spawn)\b.{0,60}\bteams?\b'
            .'|\bteams?\b.{0,40}\b(generate|random|dummy|placeholder|fake|auto[- ]?seed)\b'
            .'|\b(distribut\w*|assign|split)\b.{0,40}\b(teams?|groups?|squads?)\b'
            .'|\b(teams?|squads?)\b.{0,60}\b(distribut\w*|into\s+groups?|in\s+to\s+groups?)\b/u',
            $haystack,
        );
    }

    private function wantsDistribution(string $prompt): bool
    {
        $haystack = mb_strtolower($prompt);

        return (bool) preg_match('/\b(distribut\w*|assign|split|into\s+groups?|in\s+to\s+groups?|group stage)\b/u', $haystack);
    }

    private function requestedTeamCount(string $prompt, int $fallback): int
    {
        if (preg_match('/\b(\d{1,3})\s*(?:[- ]?team|squad)s?\b/ui', $prompt, $match)) {
            return max(2, min(128, (int) $match[1]));
        }

        if (preg_match('/\b(?:generate|random|create|make|seed)\b.{0,20}\b(\d{1,3})\b/ui', $prompt, $match)) {
            return max(2, min(128, (int) $match[1]));
        }

        return $fallback;
    }

    /**
     * @param  list<array<string, mixed>>  $stagesBlueprint
     */
    private function hasGroupSlots(array $stagesBlueprint): bool
    {
        return $this->groupCount($stagesBlueprint) > 1;
    }

    /**
     * @param  list<array<string, mixed>>  $stagesBlueprint
     */
    private function groupCount(array $stagesBlueprint): int
    {
        $stage = $stagesBlueprint[0] ?? null;
        if (! is_array($stage)) {
            return 1;
        }

        $round = is_array($stage['rounds'][0] ?? null) ? $stage['rounds'][0] : [];
        $named = is_array($round['groups'] ?? null) ? count($round['groups']) : 0;
        $count = max($named, (int) ($round['number_of_groups'] ?? 1));

        return max(1, min($this->values->limit('max_groups'), $count));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTeams(int $count, int $maxPlayers, int $nameOffset): array
    {
        $teams = [];
        $adjCount = count(self::ADJECTIVES);
        $nounCount = count(self::NOUNS);

        for ($i = 0; $i < $count; $i++) {
            $index = $nameOffset + $i;
            $adj = self::ADJECTIVES[$index % $adjCount];
            $noun = self::NOUNS[(int) floor($index / $adjCount) % $nounCount];
            $suffix = $index >= ($adjCount * $nounCount) ? ' '.(int) floor($index / ($adjCount * $nounCount)) + 1 : '';
            $name = $this->values->clip($adj.' '.$noun.$suffix, $this->values->limit('team_name'), 'Team '.($index + 1));
            $short = $this->values->clip(
                mb_strtoupper(mb_substr($adj, 0, 2).mb_substr($noun, 0, 2)),
                $this->values->limit('team_short_name'),
                'T'.($index + 1),
            );

            $teams[] = [
                'name' => $name,
                'short_name' => $short,
                'players' => $this->buildPlayers($maxPlayers, $index),
                'group_name' => null,
                'stage_order' => 1,
                'round_number' => 1,
                'seed' => $index + 1,
            ];
        }

        return $teams;
    }

    /**
     * @return list<array{name: string, game_uid: null, role: ?string}>
     */
    private function buildPlayers(int $maxPlayers, int $teamIndex): array
    {
        $roles = [
            PlayerRole::IGL->value,
            PlayerRole::Fragger->value,
            PlayerRole::Support->value,
            PlayerRole::Sniper->value,
            PlayerRole::Scout->value,
        ];
        $players = [];
        $prefixCount = count(self::PLAYER_PREFIXES);

        for ($i = 0; $i < $maxPlayers; $i++) {
            $prefix = self::PLAYER_PREFIXES[($teamIndex + $i) % $prefixCount];
            $players[] = [
                'name' => $this->values->clip($prefix.($teamIndex + 1), $this->values->limit('player_name'), 'P'.($i + 1)),
                'game_uid' => null,
                'role' => $roles[$i % count($roles)] ?? null,
            ];
        }

        return $players;
    }

    /**
     * @param  list<array<string, mixed>>  $teams
     * @param  list<array<string, mixed>>  $stagesBlueprint
     * @param  list<string>  $warnings
     * @return list<array<string, mixed>>
     */
    private function distribute(
        array $teams,
        array $stagesBlueprint,
        OrganizerPlanSummaryDTO $plan,
        array &$warnings,
    ): array {
        $groupCount = $this->groupCount($stagesBlueprint);
        if ($groupCount <= 1 && count($teams) >= 8) {
            $groupCount = min($this->values->limit('max_groups'), max(2, (int) ceil(count($teams) / 16)));
        }

        $stage = is_array($stagesBlueprint[0] ?? null) ? $stagesBlueprint[0] : [];
        $round = is_array($stage['rounds'][0] ?? null) ? $stage['rounds'][0] : [];
        $namedGroups = [];
        if (is_array($round['groups'] ?? null)) {
            foreach ($round['groups'] as $group) {
                if (is_array($group) && ! empty($group['name'])) {
                    $namedGroups[] = (string) $group['name'];
                }
            }
        }

        $labels = [];
        for ($i = 0; $i < $groupCount; $i++) {
            $labels[] = $namedGroups[$i] ?? ('Group '.chr(65 + ($i % 26)));
        }

        foreach ($teams as $index => $team) {
            $teams[$index]['group_name'] = $labels[$index % $groupCount];
            $teams[$index]['stage_order'] = 1;
            $teams[$index]['round_number'] = (int) ($round['round_number'] ?? 1);
            $teams[$index]['seed'] = intdiv($index, $groupCount) + 1;
        }

        if (! $plan->allowBulkSeeding) {
            $warnings[] = "Group distribution from the prompt needs Pro Organizer or Esports Suite. {$plan->planName} will still seed the teams and players, but leave groups empty on launch.";
        } else {
            $teamCount = count($teams);
            $warnings[] = "Distributed {$teamCount} teams across {$groupCount} group(s) in stage 1.";
        }

        return $teams;
    }
}
