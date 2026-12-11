<?php

declare(strict_types=1);

namespace App\Actions\Tournament;

use App\DTOs\AutoDistributeTeamsDTO;
use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\DTOs\Tournament\TournamentCopilotBlueprintDTO;
use App\Models\Group;
use App\Models\Round;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Services\PlanQuotaService;
use Illuminate\Support\Collection;

class SeedTournamentCopilotRosterAction
{
    public function __construct(
        private readonly CreateTeamAction $createTeam,
        private readonly AddPlayerAction $addPlayer,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly AutoDistributeTeamsAction $autoDistribute,
        private readonly PlanQuotaService $planQuotaService,
    ) {}

    /**
     * @return array{teams_created: int, players_created: int, assigned: int}
     */
    public function handle(Tournament $tournament, TournamentCopilotBlueprintDTO $blueprint, Collection $roundsByKey): array
    {
        $teamsSeed = $blueprint->teamsSeed;
        if ($teamsSeed === []) {
            return ['teams_created' => 0, 'players_created' => 0, 'assigned' => 0];
        }

        $plan = $this->planQuotaService->getOrganizerPlanSummary((int) $tournament->created_by);
        $createdTeams = 0;
        $createdPlayers = 0;
        $assigned = 0;
        $explicitAssignments = 0;

        foreach ($teamsSeed as $seed) {
            if (! is_array($seed)) {
                continue;
            }

            $team = $this->createTeam->handle(CreateTeamDTO::fromArray([
                'name' => (string) ($seed['name'] ?? ''),
                'short_name' => $seed['short_name'] ?? null,
            ], (int) $tournament->created_by), $tournament);

            $createdTeams++;
            $createdPlayers += $this->seedPlayers($tournament, $team, $seed['players'] ?? []);

            if ($plan->allowBulkSeeding && ! empty($seed['group_name'])) {
                $assigned += $this->assignToGroup($roundsByKey, $team, $seed) ? 1 : 0;
                $explicitAssignments++;
            }
        }

        if ($plan->allowBulkSeeding && $explicitAssignments === 0 && $roundsByKey->isNotEmpty()) {
            $assigned += $this->balanceUnassigned($roundsByKey->first());
        }

        return [
            'teams_created' => $createdTeams,
            'players_created' => $createdPlayers,
            'assigned' => $assigned,
        ];
    }

    private function seedPlayers(Tournament $tournament, Team $team, mixed $players): int
    {
        if (! is_array($players)) {
            return 0;
        }

        $count = 0;
        foreach ($players as $player) {
            if (! is_array($player) || trim((string) ($player['name'] ?? '')) === '') {
                continue;
            }

            $this->addPlayer->handle(CreatePlayerDTO::fromArray([
                'name' => (string) $player['name'],
                'game_uid' => $player['game_uid'] ?? null,
                'role' => $player['role'] ?? null,
            ], (int) $team->id, (int) $tournament->created_by), $tournament);
            $count++;
        }

        return $count;
    }

    /**
     * @param  Collection<string, Round>  $roundsByKey
     * @param  array<string, mixed>  $seed
     */
    private function assignToGroup(Collection $roundsByKey, Team $team, array $seed): bool
    {
        $key = ((int) ($seed['stage_order'] ?? 1)).':'.((int) ($seed['round_number'] ?? 1));
        $round = $roundsByKey->get($key);
        if (! $round instanceof Round) {
            $round = $roundsByKey->first();
        }
        if (! $round instanceof Round) {
            return false;
        }

        $round->loadMissing('groups');
        $groupName = mb_strtolower(trim((string) ($seed['group_name'] ?? '')));
        $group = $round->groups->first(
            static fn (Group $group): bool => mb_strtolower(trim((string) $group->name)) === $groupName
        );

        if (! $group instanceof Group) {
            return false;
        }

        $seedNumber = isset($seed['seed']) && is_numeric($seed['seed'])
            ? max(1, (int) $seed['seed'])
            : ((int) $group->teams()->count()) + 1;

        $this->groupRepository->addTeam($group, (int) $team->id, $seedNumber);

        return true;
    }

    private function balanceUnassigned(Round $round): int
    {
        $result = $this->autoDistribute->handle(new AutoDistributeTeamsDTO(
            roundId: (int) $round->id,
            shuffle: false,
        ));

        return (int) ($result['assigned'] ?? 0);
    }
}
