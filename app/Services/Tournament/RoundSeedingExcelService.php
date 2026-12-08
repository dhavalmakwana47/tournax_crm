<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\ImportedSeedingRowDTO;
use App\DTOs\ImportRoundSeedingDTO;
use App\Exceptions\GroupException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Models\Group;
use App\Models\Round;
use App\Models\Team;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\PlanQuotaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RoundSeedingExcelService
{
    private const MAX_REPORTED_ERRORS = 15;
    private const HEADER_ROW = ['group_name', 'team_name', 'short_name', 'seed'];

    /**
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'group_name' => ['group_name', 'group', 'lobby', 'lobby_name', 'groupname'],
        'team_name'  => ['team_name', 'team', 'squad_name', 'squad', 'teamname'],
        'short_name' => ['short_name', 'tag', 'team_tag', 'short', 'shortname'],
        'seed'       => ['seed', 'slot', 'slot_number', 'seed_number', 'order'],
    ];

    public function __construct(
        private readonly RoundRepositoryInterface $roundRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly PlanQuotaService $planQuotaService,
        private readonly SpreadsheetWorkbookService $workbookService,
    ) {}

    public function generateSampleWorkbook(Round $round): string
    {
        $round->loadMissing('stage', 'groups');
        $groups = $round->groups->sortBy('display_order')->values();

        if ($groups->isEmpty()) {
            $groupNames = ['Group A', 'Group B'];
        } else {
            $groupNames = $groups->pluck('name')->values()->all();
        }

        $registeredTeams = $this->teamRepository
            ->getByTournament((int) $round->stage->tournament_id)
            ->take(8)
            ->values();

        $rows = $registeredTeams->isNotEmpty()
            ? $this->buildSampleRowsFromTeams($registeredTeams, $groupNames)
            : $this->buildFallbackSampleRows($groupNames);

        return $this->workbookService->writeXlsx('tournax-seeding-sample-', self::HEADER_ROW, $rows);
    }

    public function exportRoundSeedingWorkbook(Round $round): string
    {
        $round->loadMissing('groups.teams');
        $groups = $round->groups->sortBy('display_order')->values();
        $rows   = [];

        foreach ($groups as $group) {
            $sortedTeams = $group->teams
                ->sortBy(static fn (Team $team): array => [
                    $team->pivot?->seed ?? PHP_INT_MAX,
                    strtolower($team->name),
                ])
                ->values();

            foreach ($sortedTeams as $team) {
                $seed = $team->pivot?->seed;
                $rows[] = [
                    $group->name,
                    $team->name,
                    $team->short_name ?? '',
                    $seed !== null ? (string) $seed : '',
                ];
            }
        }

        return $this->workbookService->writeXlsx('tournax-seeding-export-', self::HEADER_ROW, $rows);
    }

    /**
     * @return array{assigned: int, updated: int, skipped: int, rows_processed: int, tournament_id: int, round_name: string, report: array<string, mixed>}
     *
     * @throws GroupException
     * @throws ValidationException
     */
    public function import(ImportRoundSeedingDTO $dto): array
    {
        $rows = $this->readSpreadsheetRows($dto);

        if ($rows === []) {
            $report = $this->workbookService->buildImportReport(
                scope:     'seeding',
                title:     'Lobby Seeding Import Report',
                processed: 0,
                succeeded: 0,
                skipped:   0,
                failed:    1,
                details:   ['assigned' => 0, 'updated' => 0],
                logs:      [['row' => 'File', 'status' => 'failed', 'label' => 'Spreadsheet', 'message' => 'No seeding rows were found in the uploaded spreadsheet.']],
            );

            throw SpreadsheetImportValidationException::withReport([
                'file' => 'No seeding rows were found in the uploaded spreadsheet.',
            ], $report);
        }

        return DB::transaction(function () use ($dto, $rows): array {
            $round        = $this->roundRepository->findWithSeedingRelations($dto->roundId);
            $tournamentId = (int) $round->stage->tournament_id;

            $this->assertOrganizer($round, $dto->organizerId);
            $this->planQuotaService->assertFeatureEnabled(
                (int) $round->stage->tournament->created_by,
                'allow_bulk_seeding',
                'Bulk squad seeding',
            );

            if ($round->groups->isEmpty()) {
                throw new GroupException('Create lobby groups for this round before importing seeding.', 400);
            }

            $plan   = $this->resolveAssignments($rows, $round, $dto->replaceExisting);
            $result = $this->persistAssignments($plan);

            $report = $this->workbookService->buildImportReport(
                scope:     'seeding',
                title:     "Lobby Seeding Import Report ({$round->name})",
                processed: count($rows),
                succeeded: $result['assigned'] + $result['updated'],
                skipped:   $result['skipped'],
                failed:    0,
                details:   ['assigned' => $result['assigned'], 'updated' => $result['updated']],
                logs:      $result['logs'],
            );

            Log::info('Organizer imported round seeding from spreadsheet', [
                'organizer_id'   => $dto->organizerId,
                'tournament_id'  => $tournamentId,
                'round_id'       => $round->id,
                'assigned'       => $result['assigned'],
                'updated'        => $result['updated'],
                'skipped'        => $result['skipped'],
                'rows_processed' => count($rows),
            ]);

            return [
                'assigned'       => $result['assigned'],
                'updated'        => $result['updated'],
                'skipped'        => $result['skipped'],
                'rows_processed' => count($rows),
                'tournament_id'  => $tournamentId,
                'round_name'     => $round->name,
                'report'         => $report,
            ];
        });
    }

    /**
     * @param Collection<int, Team> $teams
     * @param list<string> $groupNames
     * @return list<list<string>>
     */
    private function buildSampleRowsFromTeams(Collection $teams, array $groupNames): array
    {
        $groupSeeds = [];
        $groupCount = count($groupNames);
        $rows       = [];

        foreach ($teams as $index => $team) {
            $groupName             = $groupNames[$index % $groupCount];
            $groupSeeds[$groupName] = ($groupSeeds[$groupName] ?? 0) + 1;

            $rows[] = [
                $groupName,
                $team->name,
                $team->short_name ?? '',
                (string) $groupSeeds[$groupName],
            ];
        }

        return $rows;
    }

    /**
     * @param list<string> $groupNames
     * @return list<list<string>>
     */
    private function buildFallbackSampleRows(array $groupNames): array
    {
        $samples = [
            ['name' => 'Alpha Warriors', 'tag' => 'ALPH'],
            ['name' => 'Apex Legends',   'tag' => 'APEX'],
            ['name' => 'Crimson Five',   'tag' => 'CRMS'],
            ['name' => 'Shadow Wolves',  'tag' => 'SHDW'],
        ];

        $groupSeeds = [];
        $groupCount = count($groupNames);
        $rows       = [];

        foreach ($samples as $index => $sample) {
            $groupName              = $groupNames[$index % $groupCount];
            $groupSeeds[$groupName] = ($groupSeeds[$groupName] ?? 0) + 1;

            $rows[] = [$groupName, $sample['name'], $sample['tag'], (string) $groupSeeds[$groupName]];
        }

        return $rows;
    }

    /**
     * @return list<ImportedSeedingRowDTO>
     *
     * @throws ValidationException
     */
    private function readSpreadsheetRows(ImportRoundSeedingDTO $dto): array
    {
        $sheetData = $this->workbookService->readSpreadsheet(
            file:                 $dto->file,
            headerAliases:        self::HEADER_ALIASES,
            requiredColumns:      ['group_name', 'team_name'],
            missingHeaderMessage: 'The spreadsheet must include a header row with "group_name" and "team_name" columns.',
        );

        $columnMap = $sheetData['column_map'];
        $parsed    = [];

        foreach ($sheetData['rows'] as $row) {
            $cells    = $row['cells'];
            $parsed[] = new ImportedSeedingRowDTO(
                rowNumber: $row['row_number'],
                groupName: $this->workbookService->pickCell($cells, $columnMap, 'group_name') ?? '',
                teamName:  $this->workbookService->pickCell($cells, $columnMap, 'team_name') ?? '',
                shortName: $this->workbookService->pickNullableCell($cells, $columnMap, 'short_name'),
                rawSeed:   $this->workbookService->pickNullableCell($cells, $columnMap, 'seed'),
            );
        }

        return $parsed;
    }

    /**
     * @param list<ImportedSeedingRowDTO> $rows
     * @return list<array{row_number: int, team_name: string, action: string, target_group: Group, from_group: ?Group, team_id: int, seed: int, existing_seed: ?int}>
     *
     * @throws ValidationException
     */
    private function resolveAssignments(array $rows, Round $round, bool $replaceExisting): array
    {
        $tournamentId = (int) $round->stage->tournament_id;
        $groupsByName = [];
        $currentGroup = [];
        $currentSeed  = [];

        foreach ($round->groups as $group) {
            $groupsByName[mb_strtolower(trim($group->name))] = $group;

            foreach ($group->teams as $assignedTeam) {
                $teamId                = (int) $assignedTeam->id;
                $currentGroup[$teamId] = $group;
                $currentSeed[$teamId]  = $assignedTeam->pivot?->seed !== null ? (int) $assignedTeam->pivot->seed : null;
            }
        }

        $teamsByName = [];
        foreach ($this->teamRepository->getByTournament($tournamentId) as $registeredTeam) {
            $teamsByName[mb_strtolower(trim($registeredTeam->name))] = $registeredTeam;
        }

        $errors           = [];
        $failedLogs       = [];
        $failedRowNumbers = [];
        $skippedLogs      = [];
        $seenTeamRows     = [];
        $explicitSeeds    = [];
        $plannedActions   = [];

        $recordFailure = static function (int $rowNumber, string $label, string $message) use (&$errors, &$failedLogs, &$failedRowNumbers): void {
            $errors[]                     = "Row {$rowNumber}: {$message}";
            $failedRowNumbers[$rowNumber] = true;
            $failedLogs[]                 = [
                'row'     => "Row {$rowNumber}",
                'status'  => 'failed',
                'label'   => $label !== '' ? $label : 'Unknown Squad',
                'message' => $message,
            ];
        };

        foreach ($rows as $row) {
            $rowError = false;
            $group    = $groupsByName[mb_strtolower(trim($row->groupName))] ?? null;
            $team     = $teamsByName[mb_strtolower(trim($row->teamName))] ?? null;
            $label    = $row->teamName !== '' ? $row->teamName : $row->groupName;

            if ($row->groupName === '') {
                $recordFailure($row->rowNumber, $label, 'group_name is required.');
                $rowError = true;
            } elseif ($group === null) {
                $recordFailure($row->rowNumber, $label, "Lobby group '{$row->groupName}' does not exist in round '{$round->name}'.");
                $rowError = true;
            }

            if ($row->teamName === '') {
                $recordFailure($row->rowNumber, $label, 'team_name is required.');
                $rowError = true;
            } elseif ($team === null) {
                $recordFailure($row->rowNumber, $label, "Squad '{$row->teamName}' is not registered in this tournament.");
                $rowError = true;
            } else {
                $teamId = (int) $team->id;
                if (isset($seenTeamRows[$teamId])) {
                    $recordFailure($row->rowNumber, $team->name, "Duplicate squad '{$team->name}' in spreadsheet (first seen at row {$seenTeamRows[$teamId]}).");
                    $rowError = true;
                } else {
                    $seenTeamRows[$teamId] = $row->rowNumber;
                }
            }

            $parsedSeed = $this->parseSeed($row, $recordFailure);
            if ($row->rawSeed !== null && $parsedSeed === null) {
                $rowError = true;
            }

            if (! $rowError && $group !== null && $team !== null && $parsedSeed !== null) {
                $seedKey = $group->id . ':' . $parsedSeed;
                if (isset($explicitSeeds[$seedKey])) {
                    $recordFailure($row->rowNumber, $team->name, "Duplicate seed #{$parsedSeed} for '{$group->name}' (first used at row {$explicitSeeds[$seedKey]}).");
                    $rowError = true;
                } else {
                    $explicitSeeds[$seedKey] = $row->rowNumber;
                }
            }

            if ($rowError || $group === null || $team === null) {
                continue;
            }

            $teamId        = (int) $team->id;
            $existingGroup = $currentGroup[$teamId] ?? null;
            $existingSeed  = $currentSeed[$teamId] ?? null;

            if ($existingGroup === null) {
                $plannedActions[] = [
                    'row_number'    => $row->rowNumber,
                    'team_name'     => $team->name,
                    'action'        => 'assign',
                    'target_group'  => $group,
                    'from_group'    => null,
                    'team_id'       => $teamId,
                    'seed'          => $parsedSeed,
                    'existing_seed' => null,
                ];
                continue;
            }

            if (! $replaceExisting) {
                if ((int) $existingGroup->id === (int) $group->id) {
                    $skippedLogs[] = [
                        'row'     => "Row {$row->rowNumber}",
                        'status'  => 'skipped',
                        'label'   => $team->name,
                        'message' => "Already assigned to {$group->name}.",
                    ];
                    $plannedActions[] = [
                        'row_number'    => $row->rowNumber,
                        'team_name'     => $team->name,
                        'action'        => 'skip',
                        'target_group'  => $group,
                        'from_group'    => null,
                        'team_id'       => $teamId,
                        'seed'          => $existingSeed,
                        'existing_seed' => $existingSeed,
                    ];
                    continue;
                }

                $recordFailure($row->rowNumber, $team->name, "Squad '{$team->name}' is already assigned to '{$existingGroup->name}'. Enable 'Move/update squads' or unassign it first.");
                continue;
            }

            if ((int) $existingGroup->id !== (int) $group->id) {
                if ($this->groupRepository->hasMatchResultsForTeam((int) $existingGroup->id, $teamId)) {
                    $recordFailure($row->rowNumber, $team->name, "Cannot move '{$team->name}' out of '{$existingGroup->name}' because match results already exist there.");
                    continue;
                }

                $plannedActions[] = [
                    'row_number'    => $row->rowNumber,
                    'team_name'     => $team->name,
                    'action'        => 'move',
                    'target_group'  => $group,
                    'from_group'    => $existingGroup,
                    'team_id'       => $teamId,
                    'seed'          => $parsedSeed,
                    'existing_seed' => $existingSeed,
                ];
                continue;
            }

            $plannedActions[] = [
                'row_number'    => $row->rowNumber,
                'team_name'     => $team->name,
                'action'        => 'update_seed',
                'target_group'  => $group,
                'from_group'    => null,
                'team_id'       => $teamId,
                'seed'          => $parsedSeed ?? $existingSeed,
                'existing_seed' => $existingSeed,
            ];
        }

        $this->throwIfErrorsExist($errors, $round->name, count($rows), count($skippedLogs), count($failedRowNumbers), $failedLogs, $skippedLogs);

        return $this->fillAutoSeeds($plannedActions, $round);
    }

    /**
     * @param callable(int, string, string): void $recordFailure
     */
    private function parseSeed(ImportedSeedingRowDTO $row, callable $recordFailure): ?int
    {
        if ($row->rawSeed === null) {
            return null;
        }

        if (! preg_match('/^\d{1,4}$/', $row->rawSeed) || (int) $row->rawSeed < 1) {
            $recordFailure($row->rowNumber, $row->teamName, "seed '{$row->rawSeed}' must be a positive whole number (1–9999).");

            return null;
        }

        return (int) $row->rawSeed;
    }

    /**
     * @param list<string> $errors
     * @param list<array{row: string, status: string, label: string, message: string}> $failedLogs
     * @param list<array{row: string, status: string, label: string, message: string}> $skippedLogs
     *
     * @throws SpreadsheetImportValidationException
     */
    private function throwIfErrorsExist(
        array $errors,
        string $roundName,
        int $processedCount,
        int $skippedCount,
        int $failedCount,
        array $failedLogs,
        array $skippedLogs,
    ): void {
        if ($errors === []) {
            return;
        }

        $truncated = array_slice($errors, 0, self::MAX_REPORTED_ERRORS);
        if (count($errors) > self::MAX_REPORTED_ERRORS) {
            $remaining   = count($errors) - self::MAX_REPORTED_ERRORS;
            $truncated[] = "...and {$remaining} more error(s).";
        }

        $report = $this->workbookService->buildImportReport(
            scope:     'seeding',
            title:     "Lobby Seeding Import Report ({$roundName})",
            processed: $processedCount,
            succeeded: 0,
            skipped:   $skippedCount,
            failed:    $failedCount,
            details:   ['assigned' => 0, 'updated' => 0],
            logs:      array_merge($failedLogs, $skippedLogs),
        );

        throw SpreadsheetImportValidationException::withReport([
            'file' => implode("\n", $truncated),
        ], $report);
    }

    /**
     * @param list<array{action: string, target_group: Group, from_group: ?Group, team_id: int, seed: ?int, existing_seed: ?int}> $plannedActions
     * @return list<array{action: string, target_group: Group, from_group: ?Group, team_id: int, seed: int, existing_seed: ?int}>
     */
    private function fillAutoSeeds(array $plannedActions, Round $round): array
    {
        $usedSeeds = [];

        foreach ($round->groups as $group) {
            $usedSeeds[$group->id] = [];
            foreach ($group->teams as $team) {
                if ($team->pivot?->seed !== null) {
                    $usedSeeds[$group->id][(int) $team->pivot->seed] = true;
                }
            }
        }

        foreach ($plannedActions as $item) {
            if ($item['from_group'] !== null && $item['existing_seed'] !== null) {
                unset($usedSeeds[$item['from_group']->id][$item['existing_seed']]);
            }
            if ($item['action'] === 'update_seed' && $item['existing_seed'] !== null && $item['seed'] !== $item['existing_seed']) {
                unset($usedSeeds[$item['target_group']->id][$item['existing_seed']]);
            }
            if ($item['seed'] !== null) {
                $usedSeeds[$item['target_group']->id][$item['seed']] = true;
            }
        }

        $resolved = [];
        foreach ($plannedActions as $item) {
            $groupId = (int) $item['target_group']->id;
            $seed    = $item['seed'];

            if ($seed === null) {
                $candidate = 1;
                while (isset($usedSeeds[$groupId][$candidate])) {
                    $candidate++;
                }
                $seed                          = $candidate;
                $usedSeeds[$groupId][$candidate] = true;
            }

            $item['seed'] = $seed;
            $resolved[]   = $item;
        }

        return $resolved;
    }

    /**
     * @param list<array{row_number: int, team_name: string, action: string, target_group: Group, from_group: ?Group, team_id: int, seed: int, existing_seed: ?int}> $plan
     * @return array{assigned: int, updated: int, skipped: int, logs: list<array{row: string, status: string, label: string, message: string}>}
     */
    private function persistAssignments(array $plan): array
    {
        $assigned = 0;
        $updated  = 0;
        $skipped  = 0;
        $logs     = [];

        foreach ($plan as $item) {
            $rowLabel = "Row {$item['row_number']}";
            $teamName = $item['team_name'];
            $group    = $item['target_group'];

            match ($item['action']) {
                'skip' => (function () use ($rowLabel, $teamName, $group, &$skipped, &$logs): void {
                    $skipped++;
                    $logs[] = [
                        'row'     => $rowLabel,
                        'status'  => 'skipped',
                        'label'   => $teamName,
                        'message' => "Skipped (already in {$group->name}).",
                    ];
                })(),
                'assign' => (function () use ($item, $rowLabel, $teamName, $group, &$assigned, &$logs): void {
                    $this->groupRepository->addTeam($group, $item['team_id'], $item['seed']);
                    $assigned++;
                    $logs[] = [
                        'row'     => $rowLabel,
                        'status'  => 'success',
                        'label'   => $teamName,
                        'message' => "Assigned to {$group->name} (seed #{$item['seed']}).",
                    ];
                })(),
                'move' => (function () use ($item, $rowLabel, $teamName, $group, &$updated, &$logs): void {
                    if ($item['from_group'] !== null) {
                        $this->groupRepository->removeTeam($item['from_group'], $item['team_id']);
                    }
                    $this->groupRepository->addTeam($group, $item['team_id'], $item['seed']);
                    $updated++;
                    $fromName = $item['from_group']?->name ?? 'previous group';
                    $logs[]   = [
                        'row'     => $rowLabel,
                        'status'  => 'success',
                        'label'   => $teamName,
                        'message' => "Moved from {$fromName} to {$group->name} (seed #{$item['seed']}).",
                    ];
                })(),
                'update_seed' => (function () use ($item, $rowLabel, $teamName, $group, &$updated, &$skipped, &$logs): void {
                    if ($item['seed'] === $item['existing_seed']) {
                        $skipped++;
                        $logs[] = [
                            'row'     => $rowLabel,
                            'status'  => 'skipped',
                            'label'   => $teamName,
                            'message' => "Skipped (unchanged seed #{$item['seed']} in {$group->name}).",
                        ];
                        return;
                    }
                    $this->groupRepository->updateTeamSeed($group, $item['team_id'], $item['seed']);
                    $updated++;
                    $logs[] = [
                        'row'     => $rowLabel,
                        'status'  => 'success',
                        'label'   => $teamName,
                        'message' => "Updated seed in {$group->name} to #{$item['seed']}.",
                    ];
                })(),
            };
        }

        return compact('assigned', 'updated', 'skipped', 'logs');
    }

    private function assertOrganizer(Round $round, int $userId): void
    {
        if ((int) $round->stage?->tournament?->created_by !== $userId) {
            throw new GroupException('Only the tournament organizer can perform this action.', 403);
        }
    }
}

