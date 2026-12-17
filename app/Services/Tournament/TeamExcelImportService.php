<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\DTOs\ImportedTeamPlayerRowDTO;
use App\DTOs\ImportTeamsPlayersDTO;
use App\DTOs\Scrim\ImportScrimTeamsDTO;
use App\Enums\PlayerRole;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\ScrimException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Exceptions\TeamException;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Models\Tournament;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamExcelImportService
{
    private const MAX_REPORTED_ERRORS = 15;
    private const MAX_TEAM_NAME_LENGTH = 40;

    /**
     * @var array<string, list<string>>
     */
    private const HEADER_ALIASES = [
        'team_name'   => ['team_name', 'team', 'squad_name', 'squad', 'teamname'],
        'short_name'  => ['short_name', 'tag', 'team_tag', 'short', 'shortname'],
        'country'     => ['country', 'region', 'country_code'],
        'player_name' => ['player_name', 'player', 'ign', 'in_game_name', 'playername'],
        'game_uid'    => ['game_uid', 'uid', 'player_uid', 'game_id', 'gameuid'],
        'role'        => ['role', 'player_role', 'position'],
    ];

    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly TeamRepositoryInterface $teamRepository,
        private readonly SpreadsheetWorkbookService $workbookService,
        private readonly ?ScrimRepositoryInterface $scrimRepository = null,
    ) {}

    private const SAMPLE_HEADER_ROW = ['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'];

    /**
     * Build a downloadable sample .xlsx workbook tailored to the tournament's roster size.
     */
    public function generateSampleWorkbook(Tournament $tournament): string
    {
        return $this->generateSampleWorkbookForRosterSize(
            max(1, min(4, (int) ($tournament->max_players_per_team ?: 4))),
        );
    }

    /**
     * Build a downloadable sample .xlsx workbook tailored to a scrim series roster size.
     */
    public function generateScrimSampleWorkbook(ScrimSeries $series): string
    {
        return $this->generateSampleWorkbookForRosterSize(
            max(1, min(4, (int) ($series->max_players_per_team ?: 4))),
        );
    }

    private function generateSampleWorkbookForRosterSize(int $playersPerTeam): string
    {
        $rolesPerSquad = [PlayerRole::IGL->value, PlayerRole::Fragger->value, PlayerRole::Support->value, PlayerRole::Sniper->value, PlayerRole::Scout->value];

        $sampleSquads = [
            ['name' => 'Alpha Warriors', 'tag' => 'ALPH', 'country' => 'IND', 'prefix' => 'Alpha', 'uidBase' => 5123456701],
            ['name' => 'Apex Legends',   'tag' => 'APEX', 'country' => 'IND', 'prefix' => 'Apex',  'uidBase' => 5223456701],
        ];

        $rows = [];
        foreach ($sampleSquads as $squad) {
            for ($i = 0; $i < $playersPerTeam; $i++) {
                $rows[] = [
                    $squad['name'],
                    $squad['tag'],
                    $squad['country'],
                    $squad['prefix'] . '_P' . ($i + 1),
                    (string) ($squad['uidBase'] + $i),
                    $rolesPerSquad[$i] ?? PlayerRole::Fragger->value,
                ];
            }
        }

        return $this->writeTeamsWorkbook('tournax-teams-sample-', $rows);
    }

    /**
     * Export all teams and their players registered in a tournament using the import-compatible .xlsx format.
     */
    public function exportTournamentWorkbook(Tournament $tournament): string
    {
        $teams = $this->teamRepository->getByTournament($tournament->id);

        return $this->serializeTeamsToWorkbook($teams, 'tournax-teams-export-');
    }

    /**
     * Export all active squads booked in a scrim slot session using the import-compatible .xlsx format.
     */
    public function exportScrimSessionWorkbook(ScrimSession $session): string
    {
        $bookings = $this->scrimRepository
            ? $this->scrimRepository->getSessionBookingsWithPlayers($session->id)
            : collect();

        $teams = $bookings->map(static fn ($booking): ?Team => $booking->team)->filter()->values();

        return $this->serializeTeamsToWorkbook($teams, "tournax-scrim-slot-{$session->id}-");
    }

    /**
     * @param iterable<int, Team> $teams
     */
    private function serializeTeamsToWorkbook(iterable $teams, string $filenamePrefix): string
    {
        $rows = [];

        foreach ($teams as $team) {
            if ($team->players->isEmpty()) {
                $rows[] = [
                    $team->name,
                    $team->short_name ?? '',
                    $team->country ?? '',
                    '',
                    '',
                    '',
                ];
                continue;
            }

            foreach ($team->players as $player) {
                $roleValue = $player->role instanceof PlayerRole
                    ? $player->role->value
                    : (string) ($player->role ?? '');

                $rows[] = [
                    $team->name,
                    $team->short_name ?? '',
                    $team->country ?? '',
                    $player->name,
                    $player->game_uid ?? '',
                    $roleValue,
                ];
            }
        }

        return $this->writeTeamsWorkbook($filenamePrefix, $rows);
    }

    /**
     * @param list<list<string>> $rows
     */
    private function writeTeamsWorkbook(string $filenamePrefix, array $rows): string
    {
        return $this->workbookService->writeXlsx($filenamePrefix, self::SAMPLE_HEADER_ROW, $rows);
    }

    /**
     * Parse, validate, and persist squads + players from an uploaded spreadsheet.
     *
     * @return array{teams_created: int, players_created: int, teams_skipped: int, rows_processed: int}
     *
     * @throws TeamException
     * @throws ValidationException
     */
    public function import(ImportTeamsPlayersDTO $dto): array
    {
        $rows = $this->readSpreadsheetRows($dto->file);
        $this->assertRowsNotEmpty($rows);

        return DB::transaction(function () use ($dto, $rows): array {
            $tournament = $this->tournamentRepository->lockForRegistration($dto->tournamentId);
            $this->assertOrganizer($tournament, $dto->organizerId);

            $maxPlayers     = max(1, (int) ($tournament->max_players_per_team ?: 4));
            $currentTeams   = $this->teamRepository->countTournamentTeams($tournament->id);
            $maxTeams       = (int) $tournament->max_teams;
            $availableSlots = max(0, $maxTeams - $currentTeams);

            $grouped = $this->validateAndGroupRowsForContext(
                rows:              $rows,
                existingTeamNames: $this->teamRepository->getRegisteredTeamNamesInTournament($tournament->id),
                existingGameUids:  $this->teamRepository->getRegisteredGameUidsInTournament($tournament->id),
                maxPlayers:        $maxPlayers,
                availableSlots:    $availableSlots,
                maxCapacity:       $maxTeams,
                contextLabel:      'this tournament',
                skipExisting:      $dto->skipExisting,
            );

            $created = $this->persistGroupedTeams(
                $grouped['teams_to_create'],
                $dto->organizerId,
                function (Team $team) use ($tournament): void {
                    $this->teamRepository->registerToTournament(
                        $team->id,
                        $tournament->id,
                        TournamentTeamStatus::Approved,
                    );
                },
            );

            $logs   = array_merge($created['success_logs'], $grouped['skipped_logs']);
            $report = $this->workbookService->buildImportReport(
                scope:     'teams',
                title:     'Squads & Players Import Report',
                processed: count($rows),
                succeeded: $created['teams_created'],
                skipped:   $grouped['teams_skipped'],
                failed:    0,
                details:   ['teams_created' => $created['teams_created'], 'players_created' => $created['players_created']],
                logs:      $logs,
            );

            Log::info('Organizer imported teams and players from spreadsheet', [
                'organizer_id'    => $dto->organizerId,
                'tournament_id'   => $tournament->id,
                'teams_created'   => $created['teams_created'],
                'players_created' => $created['players_created'],
                'teams_skipped'   => $grouped['teams_skipped'],
                'rows_processed'  => count($rows),
            ]);

            return [
                'teams_created'   => $created['teams_created'],
                'players_created' => $created['players_created'],
                'teams_skipped'   => $grouped['teams_skipped'],
                'rows_processed'  => count($rows),
                'report'          => $report,
            ];
        });
    }

    /**
     * Parse, validate, and enroll squads + confirmed bookings into a Scrim Session from a spreadsheet.
     *
     * @return array{teams_created: int, players_created: int, teams_skipped: int, rows_processed: int, report: array<string, mixed>}
     */
    public function importForScrimSession(ImportScrimTeamsDTO $dto): array
    {
        $rows = $this->readSpreadsheetRows($dto->file);
        $this->assertRowsNotEmpty($rows);

        return DB::transaction(function () use ($dto, $rows): array {
            if ($this->scrimRepository === null) {
                throw new ScrimException('Scrim repository is not configured.');
            }

            $session = $this->scrimRepository->lockSessionForImport($dto->sessionId);
            $series  = $session->series;

            if ($series === null || (int) $series->created_by !== $dto->organizerId) {
                throw new ScrimException('Only the scrim organizer can perform this action.', 403);
            }

            $maxPlayers     = max(1, (int) ($series->max_players_per_team ?: 4));
            $existingNames  = $this->scrimRepository->getRegisteredTeamNamesInSession($session->id);
            $existingUids   = $this->scrimRepository->getRegisteredGameUidsInSession($session->id);
            $capacity       = $session->slotTemplate?->resolvedCapacity() ?? (int) ($series->max_teams_per_slot ?: 16);
            $availableSlots = max(0, $capacity - count($existingNames));

            $grouped = $this->validateAndGroupRowsForContext(
                rows:              $rows,
                existingTeamNames: $existingNames,
                existingGameUids:  $existingUids,
                maxPlayers:        $maxPlayers,
                availableSlots:    $availableSlots,
                maxCapacity:       $capacity,
                contextLabel:      'this scrim slot',
                skipExisting:      $dto->skipExisting,
            );

            $nextSlot = $this->scrimRepository->nextAvailableSlotNumber($session->id);

            $created = $this->persistGroupedTeams(
                $grouped['teams_to_create'],
                $dto->organizerId,
                function (Team $team) use ($session, $dto, &$nextSlot): void {
                    $this->scrimRepository->createConfirmedBooking(
                        sessionId:     $session->id,
                        teamId:        $team->id,
                        organizerId:   $dto->organizerId,
                        slotNumber:    $nextSlot++,
                        referenceCode: 'SCR-' . Str::upper(Str::random(6)),
                    );
                },
            );

            $logs   = array_merge($created['success_logs'], $grouped['skipped_logs']);
            $report = $this->workbookService->buildImportReport(
                scope:     'teams',
                title:     'Scrim Squads & Players Import Report',
                processed: count($rows),
                succeeded: $created['teams_created'],
                skipped:   $grouped['teams_skipped'],
                failed:    0,
                details:   ['teams_created' => $created['teams_created'], 'players_created' => $created['players_created']],
                logs:      $logs,
            );

            return [
                'teams_created'   => $created['teams_created'],
                'players_created' => $created['players_created'],
                'teams_skipped'   => $grouped['teams_skipped'],
                'rows_processed'  => count($rows),
                'report'          => $report,
            ];
        });
    }

    /**
     * @param list<ImportedTeamPlayerRowDTO> $rows
     */
    private function assertRowsNotEmpty(array $rows): void
    {
        if ($rows !== []) {
            return;
        }

        $report = $this->workbookService->buildImportReport(
            scope:     'teams',
            title:     'Squads & Players Import Report',
            processed: 0,
            succeeded: 0,
            skipped:   0,
            failed:    1,
            details:   ['teams_created' => 0, 'players_created' => 0],
            logs:      [['row' => 'File', 'status' => 'failed', 'label' => 'Spreadsheet', 'message' => 'No team rows were found in the uploaded spreadsheet.']],
        );

        throw SpreadsheetImportValidationException::withReport([
            'file' => 'No team rows were found in the uploaded spreadsheet.',
        ], $report);
    }

    /**
     * @param list<array{name: string, short_name: ?string, country: ?string, row_label: string, players: list<ImportedTeamPlayerRowDTO>}> $teamsToCreate
     * @param callable(Team): void $attachTeamCallback
     * @return array{teams_created: int, players_created: int, success_logs: list<array{row: string, status: string, label: string, message: string}>}
     */
    private function persistGroupedTeams(array $teamsToCreate, int $organizerId, callable $attachTeamCallback): array
    {
        $teamsCreated   = 0;
        $playersCreated = 0;
        $successLogs    = [];

        foreach ($teamsToCreate as $teamGroup) {
            $team = $this->teamRepository->create(new CreateTeamDTO(
                name:      $teamGroup['name'],
                shortName: $teamGroup['short_name'],
                country:   $teamGroup['country'],
                createdBy: $organizerId,
            ));

            $attachTeamCallback($team);
            $teamsCreated++;

            foreach ($teamGroup['players'] as $playerRow) {
                $this->teamRepository->addPlayer(new CreatePlayerDTO(
                    teamId:  $team->id,
                    name:    (string) $playerRow->playerName,
                    gameUid: $playerRow->gameUid,
                    role:    $playerRow->role ?? PlayerRole::Fragger->value,
                    country: $playerRow->country ?? $teamGroup['country'],
                    addedBy: $organizerId,
                ));
                $playersCreated++;
            }

            $playerCount   = count($teamGroup['players']);
            $successLogs[] = [
                'row'     => $teamGroup['row_label'],
                'status'  => 'success',
                'label'   => $teamGroup['name'],
                'message' => "Imported squad with {$playerCount} player(s).",
            ];
        }

        return [
            'teams_created'   => $teamsCreated,
            'players_created' => $playersCreated,
            'success_logs'    => $successLogs,
        ];
    }

    /**
     * @return list<ImportedTeamPlayerRowDTO>
     *
     * @throws ValidationException
     */
    private function readSpreadsheetRows(UploadedFile $file): array
    {
        $sheetData = $this->workbookService->readSpreadsheet(
            file:                 $file,
            headerAliases:        self::HEADER_ALIASES,
            requiredColumns:      ['team_name'],
            missingHeaderMessage: 'The spreadsheet must include a header row with a "team_name" column.',
        );

        $columnMap = $sheetData['column_map'];
        $parsed    = [];

        foreach ($sheetData['rows'] as $row) {
            $cells    = $row['cells'];
            $parsed[] = new ImportedTeamPlayerRowDTO(
                rowNumber:  $row['row_number'],
                teamName:   $this->workbookService->pickCell($cells, $columnMap, 'team_name') ?? '',
                shortName:  $this->workbookService->pickNullableCell($cells, $columnMap, 'short_name'),
                country:    $this->uppercaseOrNull($this->workbookService->pickNullableCell($cells, $columnMap, 'country')),
                playerName: $this->workbookService->pickNullableCell($cells, $columnMap, 'player_name'),
                gameUid:    $this->workbookService->pickNullableCell($cells, $columnMap, 'game_uid'),
                role:       $this->parseRoleValue($this->workbookService->pickNullableCell($cells, $columnMap, 'role')),
            );
        }

        return $parsed;
    }

    /**
     * @param list<ImportedTeamPlayerRowDTO> $rows
     * @param list<string> $existingTeamNames
     * @param list<string> $existingGameUids
     * @return array{
     *     teams_to_create: list<array{name: string, short_name: ?string, country: ?string, row_label: string, players: list<ImportedTeamPlayerRowDTO>}>,
     *     teams_skipped: int,
     *     skipped_logs: list<array{row: string, status: string, label: string, message: string}>
     * }
     *
     * @throws ValidationException
     */
    private function validateAndGroupRowsForContext(
        array $rows,
        array $existingTeamNames,
        array $existingGameUids,
        int $maxPlayers,
        int $availableSlots,
        int $maxCapacity,
        string $contextLabel,
        bool $skipExisting,
    ): array {
        $errors            = [];
        $failedLogs        = [];
        $failedRowNumbers  = [];
        $skippedLogs       = [];
        $existingTeamMap   = array_flip($existingTeamNames);
        $existingUidMap    = array_flip($existingGameUids);
        $seenUidsInSheet   = [];
        $groupedTeams      = [];
        $skippedTeamKeys   = [];

        $validRoles = array_map(static fn (PlayerRole $r): string => $r->value, PlayerRole::cases());

        $recordFailure = static function (int $rowNumber, string $label, string $message) use (&$errors, &$failedLogs, &$failedRowNumbers): void {
            $errors[]                       = "Row {$rowNumber}: {$message}";
            $failedRowNumbers[$rowNumber]   = true;
            $failedLogs[]                   = [
                'row'     => "Row {$rowNumber}",
                'status'  => 'failed',
                'label'   => $label !== '' ? $label : 'Unknown Squad',
                'message' => $message,
            ];
        };

        foreach ($rows as $row) {
            if ($row->teamName === '') {
                $recordFailure($row->rowNumber, '', 'team_name is required.');
                continue;
            }
            if (mb_strlen($row->teamName) > self::MAX_TEAM_NAME_LENGTH) {
                $recordFailure($row->rowNumber, $row->teamName, "team_name '{$row->teamName}' exceeds " . self::MAX_TEAM_NAME_LENGTH . ' characters.');
            }
            if ($row->shortName !== null && mb_strlen($row->shortName) > 6) {
                $recordFailure($row->rowNumber, $row->teamName, "short_name '{$row->shortName}' exceeds 6 characters.");
            }
            if ($row->country !== null && mb_strlen($row->country) > 3) {
                $recordFailure($row->rowNumber, $row->teamName, "country '{$row->country}' exceeds 3 characters.");
            }

            $teamKey = mb_strtolower($row->teamName);

            if (isset($existingTeamMap[$teamKey])) {
                if ($skipExisting) {
                    if (! isset($skippedTeamKeys[$teamKey])) {
                        $skippedTeamKeys[$teamKey] = true;
                        $skippedLogs[] = [
                            'row'     => "Row {$row->rowNumber}",
                            'status'  => 'skipped',
                            'label'   => $row->teamName,
                            'message' => "Skipped (already registered in {$contextLabel}).",
                        ];
                    }
                    continue;
                }
                $recordFailure($row->rowNumber, $row->teamName, "Squad '{$row->teamName}' is already registered in {$contextLabel}.");
                continue;
            }

            if (! isset($groupedTeams[$teamKey])) {
                $groupedTeams[$teamKey] = [
                    'name'       => $row->teamName,
                    'short_name' => $row->shortName,
                    'country'    => $row->country,
                    'first_row'  => $row->rowNumber,
                    'last_row'   => $row->rowNumber,
                    'row_label'  => "Row {$row->rowNumber}",
                    'players'    => [],
                ];
            } else {
                $groupedTeams[$teamKey]['last_row']  = $row->rowNumber;
                $groupedTeams[$teamKey]['row_label'] = "Rows {$groupedTeams[$teamKey]['first_row']}–{$row->rowNumber}";
            }

            if ($row->playerName !== null) {
                if (mb_strlen($row->playerName) > 20) {
                    $recordFailure($row->rowNumber, $row->teamName, "player_name '{$row->playerName}' exceeds 20 characters.");
                }

                if ($row->role !== null && ! in_array($row->role, $validRoles, true)) {
                    $recordFailure($row->rowNumber, $row->teamName, "Invalid role '{$row->role}'. Allowed: " . implode(', ', $validRoles) . '.');
                }

                if ($row->gameUid !== null) {
                    if (! preg_match('/^\d{2,18}$/', $row->gameUid)) {
                        $recordFailure($row->rowNumber, $row->teamName, "game_uid '{$row->gameUid}' must contain 2 to 18 digits.");
                    } else {
                        $uidKey = strtolower($row->gameUid);
                        if (isset($existingUidMap[$uidKey])) {
                            $recordFailure($row->rowNumber, $row->teamName, "Game UID '{$row->gameUid}' is already registered in {$contextLabel}.");
                        } elseif (isset($seenUidsInSheet[$uidKey])) {
                            $recordFailure($row->rowNumber, $row->teamName, "Duplicate Game UID '{$row->gameUid}' in spreadsheet (first seen at row {$seenUidsInSheet[$uidKey]}).");
                        } else {
                            $seenUidsInSheet[$uidKey] = $row->rowNumber;
                        }
                    }
                }

                $groupedTeams[$teamKey]['players'][] = $row;

                if (count($groupedTeams[$teamKey]['players']) > $maxPlayers) {
                    $recordFailure($row->rowNumber, $row->teamName, "Squad '{$row->teamName}' exceeds maximum {$maxPlayers} players per team.");
                }
            } elseif ($row->gameUid !== null) {
                $recordFailure($row->rowNumber, $row->teamName, 'player_name is required when game_uid is provided.');
            }
        }

        $teamsToCreate = array_values($groupedTeams);

        if (count($teamsToCreate) > $availableSlots) {
            $capacityMessage = 'Import contains ' . count($teamsToCreate) . " new squad(s), but only {$availableSlots} team slot(s) remain (Max {$maxCapacity}).";
            $errors[]        = $capacityMessage;
            $failedLogs[]    = [
                'row'     => 'Capacity',
                'status'  => 'failed',
                'label'   => 'Slot Capacity',
                'message' => $capacityMessage,
            ];
        }

        if ($teamsToCreate === [] && $skippedTeamKeys === [] && $errors === []) {
            $emptyMessage = 'No valid squads found to import.';
            $errors[]     = $emptyMessage;
            $failedLogs[] = [
                'row'     => 'File',
                'status'  => 'failed',
                'label'   => 'Spreadsheet',
                'message' => $emptyMessage,
            ];
        }

        if ($errors !== []) {
            $truncated = array_slice($errors, 0, self::MAX_REPORTED_ERRORS);
            if (count($errors) > self::MAX_REPORTED_ERRORS) {
                $remaining   = count($errors) - self::MAX_REPORTED_ERRORS;
                $truncated[] = "...and {$remaining} more error(s).";
            }

            $failedCount = $failedRowNumbers !== [] ? count($failedRowNumbers) : count($failedLogs);
            $report      = $this->workbookService->buildImportReport(
                scope:     'teams',
                title:     'Squads & Players Import Report',
                processed: count($rows),
                succeeded: 0,
                skipped:   count($skippedTeamKeys),
                failed:    $failedCount,
                details:   ['teams_created' => 0, 'players_created' => 0],
                logs:      array_merge($failedLogs, $skippedLogs),
            );

            throw SpreadsheetImportValidationException::withReport([
                'file' => implode("\n", $truncated),
            ], $report);
        }

        return [
            'teams_to_create' => $teamsToCreate,
            'teams_skipped'   => count($skippedTeamKeys),
            'skipped_logs'    => $skippedLogs,
        ];
    }

    private function assertOrganizer(Tournament $tournament, int $userId): void
    {
        if ((int) $tournament->created_by !== $userId) {
            throw new TeamException('Only the tournament organizer can perform this action.', 403);
        }
    }

    private function uppercaseOrNull(?string $value): ?string
    {
        return $value !== null ? strtoupper($value) : null;
    }

    private function parseRoleValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === 'in-game leader' || str_starts_with($normalized, 'igl')) {
            return PlayerRole::IGL->value;
        }

        return $normalized;
    }
}

