<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\OrganizerPlanSummaryDTO;
use App\Enums\PlayerRole;

final class TournamentCopilotRosterNormalizer
{
    public function __construct(
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @param  list<string>  $warnings
     * @return list<array<string, mixed>>
     */
    public function normalize(
        mixed $rawTeams,
        int $maxTeams,
        int $maxPlayersPerTeam,
        OrganizerPlanSummaryDTO $plan,
        array &$warnings,
    ): array {
        $incoming = is_array($rawTeams) ? array_values(array_filter($rawTeams, 'is_array')) : [];
        if ($incoming === []) {
            return [];
        }

        $kept = [];
        $seenNames = [];

        foreach ($incoming as $team) {
            if (count($kept) >= $maxTeams) {
                break;
            }

            $normalized = $this->normalizeTeam($team, $maxPlayersPerTeam, $seenNames);
            if ($normalized === null) {
                continue;
            }

            $kept[] = $normalized;
            $seenNames[mb_strtolower($normalized['name'])] = true;
        }

        if (count($incoming) > count($kept)) {
            $warnings[] = 'Some seeded teams were skipped because names were missing/duplicated or the tournament team cap was reached.';
        }

        $this->warnWhenDistributionLocked($kept, $plan, $warnings);

        return $kept;
    }

    /**
     * @param  array<string, mixed>  $team
     * @param  array<string, true>  $seenNames
     * @return array<string, mixed>|null
     */
    private function normalizeTeam(array $team, int $maxPlayersPerTeam, array $seenNames): ?array
    {
        $name = $this->values->clip($team['name'] ?? '', $this->values->limit('team_name'), '');
        if ($name === '' || isset($seenNames[mb_strtolower($name)])) {
            return null;
        }

        $short = $this->values->clip($team['short_name'] ?? '', $this->values->limit('team_short_name'), '');
        $groupName = $this->values->clip($team['group_name'] ?? '', $this->values->limit('group_name'), '');

        return [
            'name' => $name,
            'short_name' => $short !== '' ? mb_strtoupper($short) : null,
            'players' => $this->normalizePlayers($team['players'] ?? [], $maxPlayersPerTeam),
            'group_name' => $groupName !== '' ? $groupName : null,
            'stage_order' => $this->values->boundedInt($team['stage_order'] ?? 1, 1, 20),
            'round_number' => $this->values->boundedInt($team['round_number'] ?? 1, 1, 30),
            'seed' => isset($team['seed']) && is_numeric($team['seed'])
                ? max(1, min(100, (int) $team['seed']))
                : null,
        ];
    }

    /**
     * @return list<array{name: string, game_uid: ?string, role: ?string}>
     */
    private function normalizePlayers(mixed $rawPlayers, int $maxPlayersPerTeam): array
    {
        $incoming = is_array($rawPlayers) ? array_values(array_filter($rawPlayers, 'is_array')) : [];
        $kept = [];
        $seen = [];

        foreach ($incoming as $player) {
            if (count($kept) >= $maxPlayersPerTeam) {
                break;
            }

            $name = $this->values->clip($player['name'] ?? '', $this->values->limit('player_name'), '');
            if ($name === '' || isset($seen[mb_strtolower($name)])) {
                continue;
            }

            $kept[] = [
                'name' => $name,
                'game_uid' => $this->normalizeGameUid($player['game_uid'] ?? null),
                'role' => $this->normalizeRole($player['role'] ?? null),
            ];
            $seen[mb_strtolower($name)] = true;
        }

        return $kept;
    }

    private function normalizeGameUid(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $uid = preg_replace('/\D+/', '', trim((string) $value)) ?? '';
        if (strlen($uid) < 2 || strlen($uid) > 18) {
            return null;
        }

        return $uid;
    }

    private function normalizeRole(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $role = strtolower(trim($value));

        return PlayerRole::tryFrom($role)?->value;
    }

    /**
     * @param  list<array<string, mixed>>  $teams
     * @param  list<string>  $warnings
     */
    private function warnWhenDistributionLocked(array $teams, OrganizerPlanSummaryDTO $plan, array &$warnings): void
    {
        $wantsDistribution = false;
        foreach ($teams as $team) {
            if (! empty($team['group_name'])) {
                $wantsDistribution = true;
                break;
            }
        }

        if (! $wantsDistribution || $plan->allowBulkSeeding) {
            return;
        }

        $warnings[] = "Group distribution from the prompt needs Pro Organizer or Esports Suite. {$plan->planName} will still seed the teams and players, but leave groups empty.";
    }
}
